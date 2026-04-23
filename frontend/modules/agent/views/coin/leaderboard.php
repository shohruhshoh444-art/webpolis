<?php

use yii\helpers\Html;
use yii\helpers\Url;
  
/* @var $this yii\web\View */

$this->title = Yii::t('frontend', 'Leaderboard');
$this->params['breadcrumbs'][] = $this->title;

$js = <<<JS
    function loadLeaderboard() {
        $.ajax({
            url: '/agent/coin/get-leaderboard',
            type: 'GET',
            success: function(response) {
                if (response.success) {
                    // Display current user rank
                    if (response.currentUser) {
                        let userHtml = `
                            <div class="alert alert-info border-0 shadow-sm d-flex align-items-center justify-content-between mb-4">
                                <div class="d-flex align-items-center">
                                    <div class="bg-white rounded-circle d-flex align-items-center justify-content-center mr-3 shadow-sm" style="width: 50px; height: 50px; margin-right: 15px;">
                                        <span class="font-weight-bold text-primary" style="font-size: 1.2em;">#\${response.currentUser.rank}</span>
                                    </div>
                                    <div>
                                        <h5 class="mb-0 font-weight-bold">\${response.currentUser.translations.your_rank}</h5>
                                        <small class="text-muted">\${response.currentUser.translations.keep_earning}</small>
                                    </div>
                                </div>
                                <div class="text-right font-weight-bold text-warning" style="font-size: 1.2em;">
                                    <img src="/themes/v1/img/coin-gold.png" alt="Coins" style="width: 24px; height: 24px; vertical-align: text-bottom;" onerror="this.src='https://cdn-icons-png.flaticon.com/512/217/217853.png'">
                                    \${new Intl.NumberFormat('ru-RU').format(response.currentUser.total_earned)}
                                </div>
                            </div>
                        `;
                        $('#current-user-rank').html(userHtml);
                    } else {
                        $('#current-user-rank').html(`
                            <div class="alert alert-warning border-0 shadow-sm text-center mb-4">
                                \${response.currentUser.translations.not_ranked}
                            </div>
                        `);
                    }

                    let html = '';
                    response.leaderboard.forEach((user, index) => {
                        let rankClass = '';
                        let rankIcon = '';
                        let rankImage = '';
                        if (index === 0) {
                            rankClass = 'rank-1';
                            rankIcon = '🥇';
                            rankImage = '/themes/v1/images/contest_1st_position_reward.jpg'
                        } else if (index === 1) {
                            rankClass = 'rank-2';
                            rankIcon = '🥈';
                            rankImage = '/themes/v1/images/contest_2nd_position_reward.jpg'
                        } else if (index === 2) {
                            rankClass = 'rank-3';
                            rankIcon = '🥉';
                            rankImage = '/themes/v1/images/contest_3rd_position_reward.jpg'
                        } else {
                            rankIcon = '#' + (index + 1);
                        }

                        // Highlight current user in the list
                        let isCurrentUser = response.currentUser && response.currentUser.user_id == user.user_id;
                        let rowClass = isCurrentUser ? 'table-primary font-weight-bold' : rankClass;

                        html += `
                            <tr class="\${rowClass}">
                                <td class="text-center align-middle font-weight-bold" style="font-size: 1.2em;">\${rankIcon}</td>
                                <td class="align-middle">
                                    <div class="d-flex align-items-center">
                                        <span class="font-weight-bold">\${user.name}</span>
                                        \${isCurrentUser ? '<span class="badge badge-primary ml-2" style="margin-left: 10px;">' + response.currentUser.translations.you + '</span>' : ''}
                                    </div>
                                </td>
                                <td class="text-right align-middle font-weight-bold text-warning">
                                <img src="/themes/v1/img/coin-gold.png" alt="Coins" style="width: 20px; height: 20px; vertical-align: text-bottom;" onerror="this.src='https://cdn-icons-png.flaticon.com/512/217/217853.png'">
                                  \${new Intl.NumberFormat('ru-RU').format(user.total_earned)} 
                                </td>
                                <td><img src="\${rankImage}" style="max-width: 100px;" /> </td>
                            </tr>
                        `;
                    });
                    $('#leaderboard-body').html(html);
                }
            }
        });
    }

    $(document).ready(function() {
        loadLeaderboard();
    });
JS;
$this->registerJs($js);
?>

<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-md-8">
      <div class="card shadow-sm border-0">
        <div class="card-header bg-white border-bottom-0 pt-4 pb-0">
          <h3 class="text-center font-weight-bold mb-3">
            <i class="fas fa-trophy text-warning mr-2"></i> <?= Yii::t('frontend', 'Top Agents') ?>
          </h3>
        </div>
        <div class="card-body">
          <div id="current-user-rank"></div>
          <div class="table-responsive">
            <table class="table table-hover">
              <thead>
                <tr>
                  <th class="text-center" style="width: 80px;"><?= Yii::t('frontend', 'Rank') ?></th>
                  <th><?= Yii::t('frontend', 'Agent') ?></th>
                  <th class="text-right"><?= Yii::t('frontend', 'Total Earned') ?></th>
                </tr>
              </thead>
              <tbody id="leaderboard-body">
                <tr>
                  <td colspan="3" class="text-center py-4">
                    <div class="spinner-border text-primary" role="status">
                      <span class="sr-only">Loading...</span>
                    </div>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<style>
  .rank-1 {
    background-color: rgba(255, 215, 0, 0.1);
  }

  .rank-2 {
    background-color: rgba(192, 192, 192, 0.1);
  }

  .rank-3 {
    background-color: rgba(205, 127, 50, 0.1);
  }
</style>
