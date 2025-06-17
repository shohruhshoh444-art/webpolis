<?php
use yii\helpers\Html;
?>

<div class="video-posts-index">
    <div class="container-fluid">
        <div class="row mb-4">
            <div class="col-12">
                <h1 class="page-title text-center">
                    <i class="fas fa-video mr-2"></i>
                    <?= Html::encode($this->title) ?>
                </h1>
            </div>
        </div>

        <div class="row">
            <?php foreach ($posts as $post): ?>
                <div class="col-xl-3 col-lg-4 col-md-6 col-sm-12 mb-4">
                    <div class="card video-card h-100 shadow-sm">
                        <!-- Video Player -->
                        <div class="video-wrapper">
                            <video
                                    class="card-img-top video"
                                    controls
                                    preload="metadata"
                                    poster="<?= !empty($post->thumbnail) ? Html::encode($post->thumbnail) : '' ?>"
                                    style="width: 100%; height: 200px; object-fit: cover;">
                                <source src="<?= Html::encode($post->video_url) ?>" type="video/mp4">
                                <source src="<?= Html::encode($post->video_url) ?>" type="video/webm">
                                <source src="<?= Html::encode($post->video_url) ?>" type="video/ogg">
                                <?=Yii::t('backend','Sizning brauzeringiz video tegini qo\'llab-quvvatlamaydi.')?>
                                <a href="<?= Html::encode($post->video_url) ?>" target="_blank">
                                    <?=Yii::t('backend','Videoni yuklab olish')?>
                                </a>
                            </video>
                        </div>

                        <div class="card-body d-flex flex-column">
                            <!-- Title -->
                            <?php if (!empty($post->title)): ?>
                                <h5 class="card-title video-title">
                                    <?= Html::encode($post->title) ?>
                                </h5>
                            <?php endif; ?>

                            <!-- Description -->
                            <?php if (!empty($post->description)): ?>
                                <p class="card-text description-text flex-grow-1">
                                    <?= Html::encode(mb_substr($post->description, 0, 120)) ?>
                                    <?php if (mb_strlen($post->description) > 120): ?>
                                        <span class="text-muted">...</span>
                                        <button class="btn btn-link btn-sm p-0 read-more-btn"
                                                data-full-text="<?= Html::encode($post->description) ?>"
                                                data-short-text="<?= Html::encode(mb_substr($post->description, 0, 120)) ?>">
                                            <small><?=Yii::t('backend','Ko\'proq o\'qish')?></small>
                                        </button>
                                    <?php endif; ?>
                                </p>
                            <?php endif; ?>

                            <!-- Video Info -->
                            <div class="video-info mb-2">
                                <?php if (!empty($post->duration)): ?>
                                    <span class="badge badge-secondary mr-2">
                                    <i class="fas fa-clock mr-1"></i>
                                    <?= Html::encode($post->duration) ?>
                                </span>
                                <?php endif; ?>

                                <?php if (!empty($post->views_count)): ?>
                                    <span class="badge badge-info mr-2">
                                    <i class="fas fa-eye mr-1"></i>
                                    <?= number_format($post->views_count) ?> <?=Yii::t('backend','ko\'rishlar')?>
                                </span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="card-footer bg-light border-top-0">
                            <div class="d-flex justify-content-between align-items-center">
                                <small class="text-muted">
                                    <i class="fas fa-calendar-alt mr-1"></i>
                                    <?= Yii::$app->formatter->asDatetime($post->created_at) ?>
                                </small>

                                <div class="btn-group">
                                    <button class="btn btn-sm btn-outline-success fullscreen-btn"
                                            data-video-url="<?= Html::encode($post->video_url) ?>"
                                            title="To'liq ekranda ko'rish">
                                        <i class="fas fa-expand"></i>
                                    </button>

                                    <a href="<?= Html::encode($post->video_url) ?>"
                                       download
                                       class="btn btn-sm btn-outline-primary"
                                       title="Videoni yuklab olish">
                                        <i class="fas fa-download"></i>
                                    </a>

                                    <button class="btn btn-sm btn-outline-info share-btn"
                                            data-video-url="<?= Html::encode($post->video_url) ?>"
                                            title="Ulashish">
                                        <i class="fas fa-share-alt"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Fullscreen Modal -->
<div class="modal fade" id="fullscreenModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content bg-dark">
            <div class="modal-header border-0">
                <button type="button" class="close text-white" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <div class="modal-body p-0">
                <video id="modalVideo" class="w-100" controls autoplay>
                    <source src="" type="video/mp4">
                </video>
            </div>
        </div>
    </div>
</div>

<style>
    .video-posts-index {
        background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
        min-height: 100vh;
        padding: 20px 0;
    }

    .page-title {
        color: #2c3e50;
        font-weight: 700;
        margin-bottom: 30px;
        text-shadow: 2px 2px 4px rgba(0,0,0,0.1);
    }

    .video-card {
        border: none;
        border-radius: 15px;
        overflow: hidden;
        transition: all 0.3s ease;
        background: white;
        position: relative;
    }

    .video-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 25px rgba(0,0,0,0.15) !important;
    }

    .video-wrapper {
        position: relative;
        overflow: hidden;
    }

    .video-player {
        border-radius: 15px 15px 0 0;
        transition: transform 0.3s ease;
    }

    .video-card:hover .video-player {
        transform: scale(1.05);
    }


    .play-button {
        width: 60px;
        height: 60px;
        border-radius: 50%;
        background: rgba(255,255,255,0.9);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
        color: #007bff;
        transition: transform 0.3s ease;
    }

    .play-button:hover {
        transform: scale(1.1);
    }

    .video-title {
        color: #2c3e50;
        font-weight: 600;
        line-height: 1.3;
        margin-bottom: 10px;
    }

    .description-text {
        color: #6c757d;
        line-height: 1.4;
        font-size: 0.95rem;
    }

    .read-more-btn {
        color: #007bff;
        text-decoration: none;
        border: none;
        background: none;
        padding: 0;
        font-size: 0.85rem;
    }

    .read-more-btn:hover {
        text-decoration: underline;
    }

    .video-info .badge {
        font-size: 0.75rem;
        padding: 4px 8px;
    }

    .card-footer {
        background: rgba(248,249,250,0.8) !important;
        border-top: 1px solid rgba(0,0,0,0.05);
    }

    .btn-group .btn {
        border-radius: 6px;
        margin-left: 2px;
        transition: all 0.2s ease;
    }

    .btn-group .btn:hover {
        transform: translateY(-2px);
    }

    .modal-content {
        border-radius: 15px;
        overflow: hidden;
    }

    #modalVideo {
        max-height: 80vh;
        object-fit: contain;
    }

    @media (max-width: 768px) {
        .video-posts-index {
            padding: 10px 0;
        }

        .video-player {
            height: 180px;
        }

        .btn-group {
            flex-direction: column;
        }

        .btn-group .btn {
            margin: 1px 0;
        }
    }

    /* Custom Scrollbar */
    ::-webkit-scrollbar {
        width: 8px;
    }

    ::-webkit-scrollbar-track {
        background: #f1f1f1;
        border-radius: 10px;
    }

    ::-webkit-scrollbar-thumb {
        background: #888;
        border-radius: 10px;
    }

    ::-webkit-scrollbar-thumb:hover {
        background: #555;
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Read more functionality
        document.querySelectorAll('.read-more-btn').forEach(button => {
            button.addEventListener('click', function() {
                const fullText = this.getAttribute('data-full-text');
                const shortText = this.getAttribute('data-short-text');
                const descriptionEl = this.closest('.description-text');

                if (this.textContent.includes('Ko\'proq')) {
                    descriptionEl.innerHTML = fullText +
                        ' <button class="btn btn-link btn-sm p-0 read-more-btn" data-full-text="' +
                        fullText + '" data-short-text="' + shortText +
                        '"><small>Kamroq ko\'rsatish</small></button>';
                } else {
                    descriptionEl.innerHTML = shortText + '... ' +
                        '<button class="btn btn-link btn-sm p-0 read-more-btn" data-full-text="' +
                        fullText + '" data-short-text="' + shortText +
                        '"><small>Ko\'proq o\'qish</small></button>';
                }
            });
        });

        // Fullscreen modal functionality
        document.querySelectorAll('.fullscreen-btn').forEach(button => {
            button.addEventListener('click', function() {
                const videoUrl = this.getAttribute('data-video-url');
                const modalVideo = document.getElementById('modalVideo');
                modalVideo.src = videoUrl;
                $('#fullscreenModal').modal('show');
            });
        });

        // Share functionality
        document.querySelectorAll('.share-btn').forEach(button => {
            button.addEventListener('click', function() {
                const videoUrl = this.getAttribute('data-video-url');

                if (navigator.share) {
                    navigator.share({
                        title: 'Video ulashish',
                        url: videoUrl
                    });
                } else {
                    // Fallback - copy to clipboard
                    navigator.clipboard.writeText(videoUrl).then(() => {
                        alert('Video havolasi nusxalandi!');
                    });
                }
            });
        });

        // Video play/pause on card click
        document.querySelectorAll('.video-wrapper').forEach(wrapper => {
            wrapper.addEventListener('click', function() {
                const video = this.querySelector('video');
                if (video.paused) {
                    video.play();
                } else {
                    video.pause();
                }
            });
        });

        // Pause video when modal closes
        $('#fullscreenModal').on('hidden.bs.modal', function() {
            const modalVideo = document.getElementById('modalVideo');
            modalVideo.pause();
            modalVideo.src = '';
        });
    });
</script>