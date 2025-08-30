document.addEventListener('DOMContentLoaded', function () {
    const accordion = document.getElementById('notification-accordion');
    if (accordion) {
        accordion.addEventListener('show.bs.collapse', function (event) {
            const button = event.target.previousElementSibling.querySelector('button');
            const notificationId = button.getAttribute('data-notification-id');
            const isRead = button.getAttribute('data-is-read');
            const notificationItem = document.getElementById('notification-item-' + notificationId);
            const markAsReadUrl = button.getAttribute('data-mark-as-read-url');
            const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

            if (isRead === '0') {
                fetch(markAsReadUrl + '?id=' + notificationId, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-Token': csrfToken
                    }
                }).then(response => response.json()).then(data => {
                    if (data.success) {
                        button.setAttribute('data-is-read', '1');
                        if (notificationItem) {
                            notificationItem.classList.remove('notification-unread');
                            const title = notificationItem.querySelector('.fw-bold');
                            if(title) {
                                title.classList.remove('fw-bold');
                            }
                        }

                        const countElement = document.querySelector('#notification-bell .notification-count');
                        if (countElement) {
                            let currentCount = parseInt(countElement.textContent);
                            currentCount--;
                            if (currentCount <= 0) {
                                countElement.style.display = 'none';
                            } else {
                                countElement.textContent = currentCount;
                            }
                        }
                    }
                });
            }
        });
    }
});