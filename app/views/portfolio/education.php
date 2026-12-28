<ol class="entries">
<?php foreach ($education as $row): ?>
    <?= entry(
        $row['institution'],
        implode(', ', array_filter([$row['program'], $row['field'], $row['location']])),
        period_text($row['start_year'], $row['graduation_year']),
        $row['description'],
        ['Coursework' => $row['coursework'], 'Distinctions' => $row['distinctions']],
    ) ?>

<?php endforeach ?>
</ol>
