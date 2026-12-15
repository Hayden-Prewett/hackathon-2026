<?php

function fetchBudgetCategories(PDO $conn, int $userId): array
{
    $statement = $conn->prepare(
        'SELECT id, category, amount, spent
        FROM `budgets`
        WHERE userid = :user_id
        ORDER BY category, id'
    );
    $statement->execute(['user_id' => $userId]);

    $categories = [];
    foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $amount = filter_var(
            $row['amount'],
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 0, 'max_range' => 2147483647]]
        );
        $spent = filter_var(
            $row['spent'],
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 0, 'max_range' => 2147483647]]
        );
        if ($amount === false || $spent === false) {
            throw new UnexpectedValueException('A saved budget amount or spent amount is invalid.');
        }

        $categories[] = [
            'id' => (int) $row['id'],
            'name' => $row['category'],
            'amount' => $amount,
            'spent' => $spent,
        ];
    }

    return $categories;
}
