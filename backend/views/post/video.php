<?php
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'Video Posts';
?>

<div class="video-posts-index">
    <h1><?= Html::encode($this->title) ?></h1>

    <div class="row">
        <?php foreach ($posts as $post): ?>
            <div class="col-md-4 col-sm-6 mb-4">
                <div class="card video-card">
                    <!-- Video Thumbnail -->
                    <div class="card-img-top video-container">
                        <img src="<?= $post->getVideoThumbnail() ?>"
                             alt="<?= Html::encode($post->getVideoTitle()) ?>"
                             class="img-fluid video-thumbnail"
                             data-video-url="<?= $post->getEmbedUrl() ?>"
                             onclick="playVideo(this)">
                        <div class="play-button">
                            <i class="fas fa-play"></i>
                        </div>
                    </div>

                    <div class="card-body">
                        <h5 class="card-title">
                            <?= Html::encode($post->getVideoTitle()) ?>
                        </h5>

                        <?php if (!empty($post->description)): ?>
                            <p class="card-text">
                                <?= Html::encode(mb_substr($post->description, 0, 100)) ?>
                                <?= mb_strlen($post->description) > 100 ? '...' : '' ?>
                            </p>
                        <?php endif; ?>

                        <div class="card-footer">
                            <small class="text-muted">
                                <?= Yii::$app->formatter->asDatetime($post->created_at) ?>
                            </small>

                            <div class="btn-group float-right">
                                <a href="<?= $post->video_url ?>"
                                   target="_blank"
                                   class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-external-link-alt"></i>&nbsp;<?=Yii::t('frontend','Yuklash')?>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Video Modal -->
<div class="modal fade" id="videoModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Video</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="embed-responsive embed-responsive-16by9">
                    <iframe id="videoFrame" class="embed-responsive-item" src="" allowfullscreen></iframe>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .video-card {
        transition: transform 0.3s ease;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }

    .video-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 4px 20px rgba(0,0,0,0.15);
    }

    .video-container {
        position: relative;
        overflow: hidden;
        cursor: pointer;
    }

    .video-thumbnail {
        width: 100%;
        height: 200px;
        object-fit: cover;
        transition: transform 0.3s ease;
    }

    .video-container:hover .video-thumbnail {
        transform: scale(1.05);
    }

    .play-button {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        background: rgba(0,0,0,0.7);
        color: white;
        width: 60px;
        height: 60px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
        transition: all 0.3s ease;
    }

    .play-button:hover {
        background: rgba(0,0,0,0.9);
        transform: translate(-50%, -50%) scale(1.1);
    }

    .card-title {
        font-size: 1.1rem;
        font-weight: 600;
        color: #333;
        margin-bottom: 10px;
    }

    .card-text {
        color: #666;
        font-size: 0.9rem;
        line-height: 1.4;
    }

    .card-footer {
        background: transparent;
        border-top: 1px solid #eee;
        padding: 15px;
    }

    .btn-group .btn {
        margin-left: 5px;
    }
</style>

<script>
    function playVideo(thumbnail) {
        const videoUrl = thumbnail.getAttribute('data-video-url');
        const iframe = document.getElementById('videoFrame');
        iframe.src = videoUrl + '?autoplay=1';
        $('#videoModal').modal('show');
    }

    // Modal yopilganda video to'xtatish
    $('#videoModal').on('hidden.bs.modal', function () {
        document.getElementById('videoFrame').src = '';
    });

    function shareVideo(url, title) {
        if (navigator.share) {
            navigator.share({
                title: title,
                url: url
            });
        } else {
            // Fallback - clipboard ga copy qilish
            navigator.clipboard.writeText(url).then(function() {
                alert('Video URL nusxalandi!');
            });
        }
    }

    // Lazy loading uchun
    document.addEventListener('DOMContentLoaded', function() {
        const images = document.querySelectorAll('.video-thumbnail');

        const imageObserver = new IntersectionObserver((entries, observer) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const img = entry.target;
                    img.src = img.src;
                    img.classList.add('loaded');
                    observer.unobserve(img);
                }
            });
        });

        images.forEach(img => imageObserver.observe(img));
    });
</script>