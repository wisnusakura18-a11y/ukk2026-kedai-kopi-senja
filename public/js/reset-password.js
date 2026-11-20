const searchInput = document.getElementById('searchCustomerInput');

searchInput.addEventListener('input', () => {
    const keyword = searchInput.value.toLowerCase();

    document.querySelectorAll('.customer-card').forEach((card) => {
        card.style.display = card.dataset.search.includes(keyword) ? 'flex' : 'none';
    });
});
