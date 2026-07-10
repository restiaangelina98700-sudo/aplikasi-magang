// =============================================
// Sistem Manajemen Magang - JavaScript
// =============================================

// Toggle Sidebar (Mobile)
function toggleSidebar() {
    const sidebar = document.querySelector('.sidebar');
    const overlay = document.querySelector('.sidebar-overlay');
    sidebar.classList.toggle('show');
    if (overlay) overlay.classList.toggle('show');
}

// Close sidebar on overlay click
document.addEventListener('DOMContentLoaded', function () {
    const overlay = document.querySelector('.sidebar-overlay');
    if (overlay) {
        overlay.addEventListener('click', toggleSidebar);
    }
});

// Modal Functions
function openModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.add('show');
        document.body.style.overflow = 'hidden';
    }
}

function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.remove('show');
        document.body.style.overflow = '';
    }
}

// Close modal on overlay click
document.addEventListener('click', function (e) {
    if (e.target.classList.contains('modal-overlay')) {
        e.target.classList.remove('show');
        document.body.style.overflow = '';
    }
});

// Live Search 
function liveSearch(inputId, tableId) {
    const input = document.getElementById(inputId);
    if (!input) return;

    input.addEventListener('keyup', function () {
        const filter = this.value.toLowerCase();
        const table = document.getElementById(tableId);
        if (!table) return;

        const rows = table.querySelectorAll('tbody tr');
        rows.forEach(row => {
            const text = row.textContent.toLowerCase();
            row.style.display = text.includes(filter) ? '' : 'none';
        });
    });
}

// Filter by dropdown
function filterTable(selectId, tableId, columnIndex) {
    const select = document.getElementById(selectId);
    if (!select) return;

    select.addEventListener('change', function () {
        const filter = this.value.toLowerCase();
        const table = document.getElementById(tableId);
        if (!table) return;

        const rows = table.querySelectorAll('tbody tr');
        rows.forEach(row => {
            if (filter === '') {
                row.style.display = '';
            } else {
                const cell = row.cells[columnIndex];
                if (cell) {
                    const text = cell.textContent.toLowerCase();
                    row.style.display = text.includes(filter) ? '' : 'none';
                }
            }
        });
    });
}

// Confirm Delete
function confirmDelete(message) {
    return confirm(message || 'Apakah Anda yakin ingin menghapus data ini?');
}

// Auto-hide alerts
document.addEventListener('DOMContentLoaded', function () {
    const alerts = document.querySelectorAll('.alert:not(.alert-permanent)');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.opacity = '0';
            alert.style.transform = 'translateY(-10px)';
            setTimeout(() => alert.remove(), 300);
        }, 5000);
    });
});

// Edit modal pre-fill
function editData(modalId, data) {
    openModal(modalId);
    if (data && typeof data === 'object') {
        Object.keys(data).forEach(key => {
            const input = document.querySelector(`#${modalId} [name="${key}"]`);
            if (input) {
                input.value = data[key];
            }
        });
    }

}

// =============================================
// Camera and Profile Picture Functions
// =============================================
let cameraStream = null;

async function startCamera(previewId) {
    const video = document.getElementById(previewId);
    if (!video) return;

    try {
        cameraStream = await navigator.mediaDevices.getUserMedia({
            video: { width: 400, height: 400, facingMode: "user" },
            audio: false
        });
        video.srcObject = cameraStream;
        video.play();
    } catch (err) {
        console.error("Error accessing camera: ", err);
        alert("Gagal mengakses kamera. Harap pastikan izin kamera telah diberikan.");
    }
}

function stopCamera() {
    if (cameraStream) {
        cameraStream.getTracks().forEach(track => track.stop());
        cameraStream = null;
    }
}

function takeSnapshot(previewId, canvasId, inputId) {
    const video = document.getElementById(previewId);
    const canvas = document.getElementById(canvasId);
    const input = document.getElementById(inputId);

    if (!video || !canvas || !input) return;

    const context = canvas.getContext('2d');
    canvas.width = 300;
    canvas.height = 300;

    // Crop to square from center
    const size = Math.min(video.videoWidth, video.videoHeight);
    const x = (video.videoWidth - size) / 2;
    const y = (video.videoHeight - size) / 2;

    context.drawImage(video, x, y, size, size, 0, 0, 300, 300);

    const dataUrl = canvas.toDataURL('image/jpeg', 0.8);
    input.value = dataUrl;

    // Show preview or success state if needed
    video.style.display = 'none';
    canvas.style.display = 'block';

    return dataUrl;
}

// End of file
