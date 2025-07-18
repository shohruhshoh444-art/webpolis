<?php
// views/post/_winners_list.php

use yii\helpers\Html;
use yii\helpers\Url;
?>

<?php if (!empty($winners)): ?>
    <div class="table-responsive">
        <table class="table table-bordered table-striped table-condensed">
            <thead>
            <tr>
                <th><i class="fa fa-trophy"></i> <?= Yii::t('frontend', 'Konkurs') ?></th>
                <th><i class="fa fa-user"></i> <?= Yii::t('frontend', 'Agent') ?></th>
                <th><i class="fa fa-gift"></i> <?= Yii::t('frontend', 'Sovrin') ?></th>
                <th><i class="fa fa-calendar"></i> <?= Yii::t('frontend', 'Sana') ?></th>
                <th><i class="fa fa-cogs"></i> <?= Yii::t('frontend', 'Amal') ?></th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($winners as $winner): ?>
                <tr>
                    <td>
                        <strong><?= Html::encode($winner->post->title ?? 'N/A') ?></strong>
                        <?php if ($winner->post): ?>
                            <br><small class="text-muted">
                                ID: <?= $winner->post->id ?>
                            </small>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($winner->user): ?>
                            <strong><?= Html::encode($winner->user->getContestDisplayName()) ?></strong>
                            <br><small class="text-muted">
                                ID: <?= $winner->user->id ?>
                            </small>
                        <?php else: ?>
                            <span class="text-muted"><?= Yii::t('frontend', 'N/A') ?></span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if (!empty($winner->prize_text)): ?>
                            <div class="well well-sm" style="margin: 0; padding: 5px;">
                                <?= Html::encode(mb_substr($winner->prize_text, 0, 100)) ?>
                                <?= mb_strlen($winner->prize_text) > 100 ? '...' : '' ?>
                            </div>
                        <?php else: ?>
                            <span class="text-muted"><i><?= Yii::t('frontend', 'Belgilanmagan') ?></i></span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="label label-success">
                            <?= Yii::$app->formatter->asDate($winner->created_at, 'dd.MM.yyyy') ?>
                        </span>
                        <br><small class="text-muted">
                            <?= Yii::$app->formatter->asTime($winner->created_at, 'HH:mm') ?>
                        </small>
                    </td>
                    <td>
                        <div class="btn-group btn-group-xs">
                            <!-- View button -->
                            <?php if ($winner->post): ?>
                                <a href="<?= Url::to(['/post/view', 'id' => $winner->post->id]) ?>"
                                   class="btn btn-primary btn-xs"
                                   target="_blank"
                                   title="Konkursni ko'rish">
                                    <i class="fa fa-eye"></i>
                                </a>
                            <?php endif; ?>

                            <!-- Delete button -->
                            <button type="button"
                                    class="btn btn-danger btn-xs delete-winner"
                                    data-winner-id="<?= $winner->id ?>"
                                    title="G'olibni o'chirish">
                                <i class="fa fa-trash"></i>
                            </button>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="text-center">
        <small class="text-muted">
            <?= Yii::t('frontend', 'Oxirgi') ?> <?= count($winners) ?> <?= Yii::t('frontend', 'ta g\'olib ko\'rsatildi') ?>
        </small>
    </div>
<?php else: ?>
    <div class="callout callout-info">
        <h4><i class="fa fa-info-circle"></i> <?= Yii::t('frontend', 'Ma\'lumot') ?></h4>
        <p><?= Yii::t('frontend', 'Hozircha g\'oliblar belgilanmagan.') ?> </p>
    </div>
<?php endif; ?>

<!-- Delete winner Ajax -->
<script>
    $(document).on('click', '.delete-winner', function() {
        var winnerId = $(this).data('winner-id');
        var row = $(this).closest('tr');

        if (confirm('G\'olibni o\'chirishni tasdiqlaysizmi?')) {
            $.ajax({
                url: '<?= Url::to(['delete-winner']) ?>',
                type: 'POST',
                data: {
                    id: winnerId,
                    '<?= Yii::$app->request->csrfParam ?>': '<?= Yii::$app->request->csrfToken ?>'
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        row.fadeOut(function() {
                            $(this).remove();
                        });

                        // Show success message
                        $('#form-messages').html(
                            '<div class="alert alert-success alert-dismissible">' +
                            '<button type="button" class="close" data-dismiss="alert">&times;</button>' +
                            '<i class="fa fa-check"></i> ' + response.message +
                            '</div>'
                        );
                    } else {
                        alert('Xatolik: ' + response.message);
                    }
                },
                error: function() {
                    alert('Server xatoligi!');
                }
            });
        }
    });
</script>