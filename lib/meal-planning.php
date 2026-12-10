<?php
declare(strict_types=1);

function mealPlanCandidates(mysqli $connection, array $diets, array $allergens): array
{
    $result = $connection->query(
        'SELECT r.id, r.title, r.description, r.instructions, r.prep_minutes, r.cook_minutes,
                r.estimated_cost_idr, n.calories_kcal, n.protein_g, n.sugar_g, n.fiber_g
         FROM recipes r
         INNER JOIN recipe_nutrition n ON n.recipe_id = r.id
         WHERE r.is_published = 1 AND r.is_premium = 0
         ORDER BY r.id
         LIMIT 250'
    );
    $recipes = $result->fetch_all(MYSQLI_ASSOC);
    if (!$recipes) {
        return [];
    }

    $recipeIds = array_fill_keys(array_map(static fn(array $recipe): int => (int) $recipe['id'], $recipes), true);
    $tagsByRecipe = [];
    $tagResult = $connection->query('SELECT recipe_id, tag FROM recipe_tags');
    while ($row = $tagResult->fetch_assoc()) {
        $recipeId = (int) $row['recipe_id'];
        if (isset($recipeIds[$recipeId])) {
            $tagsByRecipe[$recipeId][] = $row['tag'];
        }
    }

    $ingredientsByRecipe = [];
    $ingredientResult = $connection->query(
        'SELECT ri.recipe_id, i.name
         FROM recipe_ingredients ri
         INNER JOIN ingredients i ON i.id = ri.ingredient_id'
    );
    while ($row = $ingredientResult->fetch_assoc()) {
        $recipeId = (int) $row['recipe_id'];
        if (isset($recipeIds[$recipeId])) {
            $ingredientsByRecipe[$recipeId][] = $row['name'];
        }
    }

    $available = [];
    foreach ($recipes as $recipe) {
        $recipeId = (int) $recipe['id'];
        $recipe['id'] = $recipeId;
        $recipe['estimated_cost_idr'] = (int) $recipe['estimated_cost_idr'];
        $recipe['ingredients'] = $ingredientsByRecipe[$recipeId] ?? [];
        $recipe['tags'] = $tagsByRecipe[$recipeId] ?? [];
        if (!$recipe['ingredients']) {
            continue;
        }

        if (array_diff($diets, $recipe['tags'])) {
            continue;
        }

        $searchable = mb_strtolower(
            $recipe['title'] . ' ' . (string) $recipe['description'] . ' ' . implode(' ', $recipe['ingredients'])
        );
        if (mealRecipeContainsAllergen($searchable, $allergens)) {
            continue;
        }

        $recipe['instructions'] = json_decode((string) $recipe['instructions'], true);
        if (!is_array($recipe['instructions'])) {
            continue;
        }
        $available[] = $recipe;
    }

    return $available;
}

function persistMealPlan(
    mysqli $connection,
    int $userId,
    string $weekStart,
    int $budget,
    string $source,
    array $meals,
    int $servings
): void {
    $connection->begin_transaction();

    try {
        $statement = $connection->prepare(
            'UPDATE meal_plans SET status = \'archived\'
             WHERE user_id = ? AND week_start = ? AND status = \'active\''
        );
        $statement->bind_param('is', $userId, $weekStart);
        $statement->execute();
        $statement->close();

        $status = 'active';
        $statement = $connection->prepare(
            'INSERT INTO meal_plans (user_id, week_start, status, generation_source, budget_snapshot_idr)
             VALUES (?, ?, ?, ?, ?)'
        );
        $statement->bind_param('isssi', $userId, $weekStart, $status, $source, $budget);
        $statement->execute();
        $planId = (int) $connection->insert_id;
        $statement->close();

        $statement = $connection->prepare(
            'INSERT INTO meal_entries
               (meal_plan_id, recipe_id, meal_date, slot, slot_number, title_snapshot,
                servings, calories_kcal, protein_g, sugar_g, fiber_g, estimated_cost_idr)
             VALUES (?, ?, ?, ?, 1, ?, ?, ?, ?, ?, ?, ?)'
        );
        foreach ($meals as $meal) {
            $recipe = $meal['recipe'];
            $recipeId = (int) $recipe['id'];
            $mealDate = (string) $meal['date'];
            $slot = (string) $meal['slot'];
            $title = (string) $recipe['title'];
            $calories = (float) $recipe['calories_kcal'];
            $protein = (float) $recipe['protein_g'];
            $sugar = (float) $recipe['sugar_g'];
            $fiber = (float) $recipe['fiber_g'];
            $cost = (int) $recipe['estimated_cost_idr'];
            $statement->bind_param(
                'iisssiddddi',
                $planId,
                $recipeId,
                $mealDate,
                $slot,
                $title,
                $servings,
                $calories,
                $protein,
                $sugar,
                $fiber,
                $cost
            );
            $statement->execute();
        }
        $statement->close();
        $connection->commit();
    } catch (mysqli_sql_exception $exception) {
        $connection->rollback();
        throw $exception;
    }
}

function mealRecipeContainsAllergen(string $searchable, array $allergens): bool
{
    $synonyms = [
        'seafood' => ['ikan', 'udang', 'kerang', 'cumi', 'kepiting'],
        'makanan laut' => ['ikan', 'udang', 'kerang', 'cumi', 'kepiting'],
        'shellfish' => ['udang', 'kerang', 'cumi', 'kepiting'],
        'kacang' => ['kacang', 'almond', 'kenari', 'mete', 'hazelnut'],
        'kacang-kacangan' => ['kacang', 'almond', 'kenari', 'mete', 'hazelnut'],
        'kacang tanah' => ['kacang tanah'],
        'peanut' => ['kacang tanah', 'peanut'],
        'tree nuts' => ['almond', 'kenari', 'mete', 'hazelnut'],
        'soy' => ['kedelai', 'tahu', 'tempe', 'kecap'],
        'soya' => ['kedelai', 'tahu', 'tempe', 'kecap'],
        'kedelai' => ['kedelai', 'tahu', 'tempe', 'kecap'],
        'susu' => ['susu', 'yogurt', 'keju'],
        'susu sapi' => ['susu', 'yogurt', 'keju'],
        'milk' => ['susu', 'yogurt', 'keju'],
        'dairy' => ['susu', 'yogurt', 'keju'],
        'lactose' => ['susu', 'yogurt', 'keju'],
        'egg' => ['telur'],
        'telur' => ['telur'],
        'fish' => ['ikan'],
        'ikan' => ['ikan'],
        'gluten' => ['gandum', 'terigu', 'roti', 'oat'],
        'wheat' => ['gandum', 'terigu', 'roti'],
    ];

    foreach ($allergens as $allergen) {
        $normalized = mb_strtolower(trim((string) $allergen));
        if ($normalized === '' || mb_strpos($searchable, $normalized) !== false) {
            if ($normalized !== '') {
                return true;
            }
            continue;
        }

        foreach ($synonyms[$normalized] ?? [] as $synonym) {
            if (mb_strpos($searchable, $synonym) !== false) {
                return true;
            }
        }
    }

    return false;
}
