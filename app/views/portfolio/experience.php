<ol class="entries">
<?php foreach ($experience as $row): ?>
    <?= entry(
        $row['title'],
        implode(', ', array_filter([$row['organization'], $row['location']])),
        period_text(month_text($row['start_date']), month_text($row['end_date']), (bool) $row['is_current']),
        $row['description'],
        ['Responsibilities' => $row['responsibilities'], 'Achievements' => $row['achievements']],
        EXPERIENCE_TYPES[$row['type']],
    ) ?>

<?php endforeach ?>
</ol>
