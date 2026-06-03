<div class="panel">
    <h1 class="h4 mb-3">Öğrenci Sonuçları</h1>
    <div class="table-responsive">
        <table class="table align-middle">
            <thead>
            <tr>
                <th>Öğrenci</th>
                <th>Sınav</th>
                <th>Durum</th>
                <th>Doğru</th>
                <th>Yanlış</th>
                <th>Boş</th>
                <th>Net</th>
                <th>Tarih</th>
                <th></th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $row): ?>
                <tr>
                    <td><?= e($row['name']) ?><div class="small muted"><?= e($row['email']) ?></div></td>
                    <td><?= e($row['title']) ?></td>
                    <td><?= e($row['status']) ?></td>
                    <td><?= (int) $row['correct_count'] ?></td>
                    <td><?= (int) $row['wrong_count'] ?></td>
                    <td><?= (int) $row['empty_count'] ?></td>
                    <td><?= e($row['net_score']) ?></td>
                    <td><?= e($row['started_at']) ?></td>
                    <td><a class="btn btn-sm btn-outline-primary" href="/attempts/<?= (int) $row['id'] ?>/result">Detay</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
