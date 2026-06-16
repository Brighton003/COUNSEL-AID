// assets/js/notifications.js

document.addEventListener('DOMContentLoaded', function () {
    const checkInterval = 5000; // Check every 5 seconds
    const bell = document.getElementById('notifBell');
    const dropdown = document.getElementById('notifDropdown');
    const badge = document.getElementById('notifBadge');
    const notifList = document.getElementById('notifList');
    const markAllRead = document.getElementById('markAllRead');

    let lastNotifCount = 0;
    let knownNotifIds = new Set();

    // Toggle Dropdown
    if (bell) {
        bell.addEventListener('click', function (e) {
            e.stopPropagation();
            dropdown.classList.toggle('show');
            if (dropdown.classList.contains('show')) {
                fetchNotifications();
            }
        });
    }

    // Close dropdown on click outside
    document.addEventListener('click', function (e) {
        if (dropdown && !dropdown.contains(e.target)) {
            dropdown.classList.remove('show');
        }
    });

    if (markAllRead) {
        markAllRead.addEventListener('click', function (e) {
            e.preventDefault();
            fetch('../api/mark_read.php')
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        fetchNotifications();
                    }
                });
        });
    }

    function getApiPath(endpoint) {
        // Find correct relative path to /api
        if (window.location.pathname.includes('/student/') ||
            window.location.pathname.includes('/counsellor/') ||
            window.location.pathname.includes('/admin/')) {
            return `../api/${endpoint}`;
        }
        return `api/${endpoint}`;
    }

    function fetchNotifications() {
        fetch(getApiPath('get_notifications.php'))
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    updateUI(data.notifications, data.count);

                    // Show toasts for NEW notifications only
                    data.notifications.forEach(notif => {
                        if (!knownNotifIds.has(notif.id)) {
                            knownNotifIds.add(notif.id);

                            // Don't show toast for messages if already on messages page
                            const isMessagesPage = window.location.pathname.includes('messages.php');
                            if (notif.type === 'emergency') {
                                showToast(notif.sender, notif.content, true);
                                playSound('emergency');
                            } else if (!isMessagesPage) {
                                showToast(notif.sender, notif.content, false);
                                playSound('message');
                            }
                        }
                    });

                    lastNotifCount = data.count;
                }
            })
            .catch(error => console.error('Error fetching notifications:', error));
    }

    function updateUI(notifications, count) {
        // Update Badge
        if (badge) {
            if (count > 0) {
                badge.innerText = count;
                badge.style.display = 'block';
            } else {
                badge.style.display = 'none';
            }
        }

        // Update List
        if (notifList) {
            if (notifications.length === 0) {
                notifList.innerHTML = '<div class="notif-empty">No new notifications</div>';
            } else {
                notifList.innerHTML = notifications.map(n => `
                    <div class="notif-item ${n.type === 'emergency' ? 'emergency' : ''}" onclick="markAsRead(${n.id}, '${n.type}')">
                        <div class="notif-title">
                            <span>${n.sender}</span>
                            <span class="notif-time">${n.time}</span>
                        </div>
                        <div class="notif-content">${n.content}</div>
                    </div>
                `).join('');
            }
        }
    }

    window.markAsRead = function (id, type) {
        fetch(`${getApiPath('mark_read.php')}?id=${id}`)
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    if (type === 'message') {
                        window.location.href = 'messages.php';
                    } else {
                        fetchNotifications();
                    }
                }
            });
    };

    function showToast(title, message, isSticky = false) {
        let container = document.getElementById('toast-container');
        if (!container) {
            container = document.createElement('div');
            container.id = 'toast-container';
            document.body.appendChild(container);
        }

        const toast = document.createElement('div');
        toast.className = 'toast-notification' + (isSticky ? ' sticky-alert' : '');
        toast.innerHTML = `
            <div class="toast-content">
                <i class="${isSticky ? 'fas fa-exclamation-triangle' : 'fas fa-envelope'} toast-icon"></i>
                <div class="toast-text">
                    <h4 class="toast-title">${title}</h4>
                    <p class="toast-message">${message}</p>
                </div>
            </div>
            <span class="toast-close">&times;</span>
        `;

        // Click handler
        toast.querySelector('.toast-content').addEventListener('click', () => {
            // In a real app we might link to the specific event
            window.location.href = 'messages.php';
        });

        toast.querySelector('.toast-close').addEventListener('click', (e) => {
            e.stopPropagation();
            removeToast(toast);
        });

        container.appendChild(toast);
        setTimeout(() => toast.classList.add('show'), 100);

        if (!isSticky) {
            setTimeout(() => removeToast(toast), 8000);
        }
    }

    function removeToast(toast) {
        toast.classList.remove('show');
        setTimeout(() => { if (toast.parentElement) toast.parentElement.removeChild(toast); }, 300);
    }

    function playSound(type) {
        // We attempt to play sound, but browsers often block autoplay without interaction
        try {
            const soundPath = type === 'emergency' ? '../assets/sounds/alert.mp3' : '../assets/sounds/notification.mp3';
            const audio = new Audio(soundPath);
            audio.play().catch(() => { });
        } catch (e) { }
    }

    // Initialize known IDs so we don't toast old stuff on load
    fetch(getApiPath('get_notifications.php'))
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                data.notifications.forEach(n => knownNotifIds.add(n.id));
                updateUI(data.notifications, data.count);
            }
        });

    // Start Polling
    setInterval(fetchNotifications, checkInterval);
});
