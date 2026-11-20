const filterTabs = document.querySelectorAll('.filter-tab');
const searchInput = document.getElementById('searchOrderInput');
const orderCards = document.querySelectorAll('.order-card');
let currentFilter = 'semua';

function applyFilters() {
    const keyword = searchInput.value.toLowerCase();

    orderCards.forEach((card) => {
        const matchesStatus = currentFilter === 'semua' || card.dataset.status === currentFilter;
        const matchesSearch = card.dataset.search.includes(keyword);

        card.style.display = matchesStatus && matchesSearch ? 'flex' : 'none';
    });
}

filterTabs.forEach((tab) => {
    tab.addEventListener('click', () => {
        filterTabs.forEach((filterTab) => filterTab.classList.remove('active'));
        tab.classList.add('active');
        currentFilter = tab.dataset.filter;
        applyFilters();
    });
});

searchInput.addEventListener('input', applyFilters);
