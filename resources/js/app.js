
let scale = 1;
let translateX = 0;
let translateY = 0;

const map = document.getElementById('school-map');

function updateMap() {
    if (!map) return;

    map.style.transform =
        `translate(${translateX}px, ${translateY}px) scale(${scale})`;
}

window.zoomIn = function () {
    scale = Math.min(scale + 0.2, 3);
    updateMap();
};

window.zoomOut = function () {
    scale = Math.max(scale - 0.2, 0.5);
    updateMap();
};

window.resetZoom = function () {
    scale = 1;
    translateX = 0;
    translateY = 0;
    updateMap();
};


// ==============================
// POPUP DETAIL RUANGAN
// ==============================

const popup = document.getElementById('location-popup');

const popupTitle = document.getElementById('popup-title');
const popupLocation = document.getElementById('popup-location');
const popupFloor = document.getElementById('popup-floor');
const popupFunction = document.getElementById('popup-function');
const popupCapacity = document.getElementById('popup-capacity');

const popupClose = document.getElementById('popup-close');
const popupCloseBottom = document.getElementById('popup-close-bottom');


// Semua hotspot dari database
document.querySelectorAll('.map-location').forEach((location) => {

    location.addEventListener('click', () => {

        // Popup tidak tersedia di halaman ini
        if (!popup) return;

        const name = location.dataset.roomName;
        const floor = location.dataset.roomFloor;
        const roomFunction = location.dataset.roomFunction;
        const capacity = location.dataset.roomCapacity;

        if (popupTitle) {
            popupTitle.textContent = name ?? 'Ruangan';
        }

        if (popupLocation) {
            popupLocation.textContent = 'Gedung Utama';
        }

        if (popupFloor) {
            popupFloor.textContent = floor ?? '-';
        }

        if (popupFunction) {
            popupFunction.textContent =
                roomFunction ?? 'Belum tersedia';
        }

        if (popupCapacity) {
            popupCapacity.textContent =
                capacity ? `${capacity} siswa` : '-';
        }

        popup.classList.remove('hidden');
    });

});


// Tutup popup
function closePopup() {
    popup?.classList.add('hidden');
}

popupClose?.addEventListener('click', closePopup);
popupCloseBottom?.addEventListener('click', closePopup);


// =========================
// SEARCH RUANGAN
// =========================

const roomSearch = document.getElementById('room-search');
const roomListItems = document.querySelectorAll('.room-list-item');
const mapLocations = document.querySelectorAll('.map-location');

if (roomSearch) {
    roomSearch.addEventListener('input', function () {
        const keyword = this.value.toLowerCase().trim();

        // Filter daftar ruangan
        roomListItems.forEach(item => {
            const name = (item.dataset.roomName || '').toLowerCase();
            const code = (item.dataset.roomCode || '').toLowerCase();

            const match =
                name.includes(keyword) ||
                code.includes(keyword);

            item.style.display = match ? '' : 'none';
        });

        // Filter & highlight hotspot di denah
        mapLocations.forEach(location => {
            const name = (location.dataset.roomName || '').toLowerCase();
            const code = (location.textContent || '').toLowerCase();

            const match =
                name.includes(keyword) ||
                code.includes(keyword);

            location.style.display = match ? '' : 'none';

            location.classList.toggle(
                'search-highlight',
                keyword !== '' && match
            );
        });
    });
}


// =========================
// KLIK DAFTAR RUANGAN
// =========================

roomListItems.forEach(item => {
    item.addEventListener('click', function () {
        const roomId = this.dataset.roomId;

        const location = document.querySelector(
            `.map-location[data-room-id="${roomId}"]`
        );

        if (!location) return;

        // Buka popup ruangan
        location.click();

        // Sorot hotspot yang dipilih
        mapLocations.forEach(room => {
            room.classList.remove('search-highlight');
        });

        location.classList.add('search-highlight');
    });
});
