// Main JavaScript File

// When page loads
document.addEventListener('DOMContentLoaded', function() {
    // Auto hide alerts after 5 seconds
    setTimeout(() => {
        document.querySelectorAll('.alert').forEach(alert => alert.style.display = 'none');
    }, 5000);

    // Close alert when X is clicked
    document.querySelectorAll('.close-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            this.parentElement.style.display = 'none';
        });
    });

    // Initialize page-specific functions
    initUsernameCheck();
    initStockForm();
    initSearchPage();
});

// Toggle mobile menu
function toggleMobileMenu() {
    document.getElementById('navMenu').classList.toggle('active');
}

// Username availability check for users page
function initUsernameCheck() {
    var usernameInput = document.getElementById('usernameInput');
    var feedback = document.getElementById('usernameFeedback');
    
    if (!usernameInput || !feedback) return;

    usernameInput.addEventListener('input', function() {
        var username = this.value.trim();
        
        if (username.length < 3) {
            feedback.style.display = 'none';
            return;
        }

        feedback.innerHTML = 'Checking...';
        feedback.style.color = 'gray';
        feedback.style.display = 'block';

        setTimeout(() => {
            fetch('../ajax/check_username.php?username=' + username)
                .then(res => res.json())
                .then(data => {
                    feedback.innerHTML = data.available ? 'Username available' : 'Username already taken';
                    feedback.style.color = data.available ? 'green' : 'red';
                });
        }, 400);
    });
}

// Stock form preview for stock movements page
function initStockForm() {
    var productSelect = document.getElementById('productSelect');
    var transactionType = document.getElementById('transactionType');
    var quantityInput = document.getElementById('quantityInput');
    var currentStockDisplay = document.getElementById('currentStockDisplay');
    var currentStockValue = document.getElementById('currentStockValue');
    var newStockPreview = document.getElementById('newStockPreview');
    var newStockValue = document.getElementById('newStockValue');

    if (!productSelect || !transactionType || !quantityInput) return;

    var currentStock = 0;

    productSelect.addEventListener('change', function() {
        var selected = this.options[this.selectedIndex];
        if (selected.value) {
            currentStock = parseInt(selected.getAttribute('data-stock')) || 0;
            currentStockValue.textContent = currentStock;
            currentStockDisplay.style.display = 'block';
            updatePreview();
        } else {
            currentStockDisplay.style.display = 'none';
            newStockPreview.style.display = 'none';
        }
    });

    transactionType.addEventListener('change', updatePreview);
    quantityInput.addEventListener('input', updatePreview);

    function updatePreview() {
        if (!productSelect.value) return;

        var type = transactionType.value;
        var qty = parseInt(quantityInput.value) || 0;
        var newStock = (type === 'restock' || type === 'return') ? currentStock + qty : currentStock - qty;

        newStockValue.textContent = newStock;
        newStockPreview.style.display = 'block';
        newStockValue.style.color = newStock < 0 ? 'red' : 'green';
    }

    var form = productSelect.closest('form');
    if (form) {
        form.addEventListener('submit', function(e) {
            var type = transactionType.value;
            var qty = parseInt(quantityInput.value) || 0;

            if (['sale', 'damaged', 'correction'].includes(type) && qty > currentStock) {
                e.preventDefault();
                alert('Not enough stock! You have ' + currentStock + ' units available.');
            }
        });
    }
}

// Quick quantity button
function setQty(val) {
    var input = document.getElementById('quantityInput');
    if (input) {
        input.value = val;
        input.dispatchEvent(new Event('input'));
    }
}

// Search page functionality
function initSearchPage() {
    var searchInput = document.getElementById('liveSearchInput');
    var resultsDropdown = document.getElementById('liveSearchResults');
    var resultsCard = document.getElementById('resultsCard');
    var resultsBody = document.getElementById('searchResultsBody');
    var resultCount = document.getElementById('resultCount');

    if (!searchInput) return;

    var searchTimer;

    searchInput.addEventListener('input', function() {
        clearTimeout(searchTimer);
        var query = this.value.trim();

        if (query.length < 2) {
            resultsDropdown.innerHTML = '';
            resultsDropdown.style.display = 'none';
            if (resultsCard) resultsCard.style.display = 'none';
            return;
        }

        searchTimer = setTimeout(() => doSearch(query), 300);
    });

    function doSearch(query) {
        var category = document.getElementById('filterCategory');
        var partner = document.getElementById('filterPartner');
        var stock = document.getElementById('filterStock');

        var url = '../ajax/product_search.php?q=' + encodeURIComponent(query);
        if (category && category.value) url += '&category=' + category.value;
        if (partner && partner.value) url += '&partner=' + partner.value;
        if (stock && stock.value) url += '&stock=' + stock.value;

        resultsDropdown.innerHTML = '<div style="padding:16px;text-align:center;">Searching...</div>';
        resultsDropdown.style.display = 'block';

        fetch(url)
            .then(res => res.json())
            .then(data => {
                showDropdownResults(data);
                showTableResults(data);
            });
    }

    function showDropdownResults(results) {
        if (results.length === 0) {
            resultsDropdown.innerHTML = '<div style="padding:16px;text-align:center;">No products found</div>';
            return;
        }

        var html = results.slice(0, 5).map(item => 
            '<div class="search-result-item" onclick="window.location.href=\'view_product.php?id=' + item.id + '\'">' +
            '<div class="result-title">' + escapeHtml(item.name) + '</div>' +
            '<div class="result-meta">' + escapeHtml(item.brand || 'N/A') + ' - ' + escapeHtml(item.category) + ' - Stock: ' + item.on_hand_qty + '</div>' +
            '</div>'
        ).join('');

        if (results.length > 5) {
            html += '<div style="padding:10px;text-align:center;color:#ec4899;">+ ' + (results.length - 5) + ' more results</div>';
        }

        resultsDropdown.innerHTML = html;
    }

    function showTableResults(results) {
        if (resultCount) resultCount.textContent = results.length;

        if (results.length === 0) {
            if (resultsCard) resultsCard.style.display = 'none';
            return;
        }

        var html = results.map(item => {
            var stockClass = item.on_hand_qty == 0 ? 'badge-danger' : 'badge-success';
            return '<tr>' +
                '<td><strong>' + escapeHtml(item.name) + '</strong><br><small>' + escapeHtml(item.sku || 'No SKU') + '</small></td>' +
                '<td>' + escapeHtml(item.brand || 'N/A') + '</td>' +
                '<td>' + escapeHtml(item.category) + '</td>' +
                '<td>Rs. ' + parseFloat(item.cost_price).toLocaleString() + '</td>' +
                '<td><span class="badge ' + stockClass + '">' + item.on_hand_qty + '</span></td>' +
                '<td>' +
                '<a href="view_product.php?id=' + item.id + '" class="btn btn-sm btn-secondary">View</a> ' +
                '<a href="update_stock.php?id=' + item.id + '" class="btn btn-sm btn-primary">Stock</a> ' +
                '<a href="edit_product.php?id=' + item.id + '" class="btn btn-sm btn-secondary">Edit</a>' +
                '</td></tr>';
        }).join('');

        if (resultsBody) resultsBody.innerHTML = html;
        if (resultsCard) resultsCard.style.display = 'block';
    }

    // Filter change events
    ['filterCategory', 'filterPartner', 'filterStock'].forEach(id => {
        var filter = document.getElementById(id);
        if (filter) {
            filter.addEventListener('change', () => {
                var query = searchInput.value.trim();
                if (query.length >= 2) doSearch(query);
            });
        }
    });

    // Hide dropdown when clicking outside
    document.addEventListener('click', function(e) {
        if (!searchInput.contains(e.target) && !resultsDropdown.contains(e.target)) {
            resultsDropdown.style.display = 'none';
        }
    });
}

// Products page search
function initProductsPage(isAdmin) {
    var searchInput = document.getElementById('liveSearch');
    var collectionFilter = document.getElementById('collectionFilter');
    var brandFilter = document.getElementById('brandFilter');
    var partnerFilter = document.getElementById('partnerFilter');
    var productsBody = document.getElementById('productsBody');
    var resultCount = document.getElementById('resultCount');
    var clearBtn = document.getElementById('clearFilters');

    if (!searchInput || !productsBody) return;

    var searchTimer;

    function onFilterChange() {
        doProductSearch();
        updateClearButton();
    }

    searchInput.addEventListener('input', function() {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(doProductSearch, 300);
        updateClearButton();
    });

    [collectionFilter, brandFilter, partnerFilter].forEach(filter => {
        if (filter) filter.addEventListener('change', onFilterChange);
    });

    if (clearBtn) {
        clearBtn.addEventListener('click', function() {
            searchInput.value = '';
            [collectionFilter, brandFilter, partnerFilter].forEach(f => { if (f) f.value = ''; });
            onFilterChange();
        });
    }

    function updateClearButton() {
        if (clearBtn) {
            var hasFilters = searchInput.value || 
                (collectionFilter && collectionFilter.value) || 
                (brandFilter && brandFilter.value) || 
                (partnerFilter && partnerFilter.value);
            clearBtn.style.display = hasFilters ? 'inline-block' : 'none';
        }
    }

    function doProductSearch() {
        var query = searchInput.value.trim();
        var category = collectionFilter ? collectionFilter.value : '';
        var brand = brandFilter ? brandFilter.value : '';
        var partner = partnerFilter ? partnerFilter.value : '';

        productsBody.innerHTML = '<tr><td colspan="7" style="text-align:center;">Loading...</td></tr>';

        var url = '../ajax/product_search.php?q=' + encodeURIComponent(query) + '&type=product';
        if (category) url += '&category=' + category;
        if (brand) url += '&brand=' + encodeURIComponent(brand);
        if (partner) url += '&partner=' + partner;

        fetch(url)
            .then(res => res.json())
            .then(data => showProductResults(data, isAdmin));
    }

    function showProductResults(results, isAdmin) {
        if (resultCount) resultCount.textContent = results.length + ' items';

        if (results.length === 0) {
            productsBody.innerHTML = '<tr><td colspan="7" style="text-align:center;">No products found</td></tr>';
            return;
        }

        productsBody.innerHTML = results.map(item => {
            var stockBadge = item.on_hand_qty == 0 ? 
                '<span class="badge badge-danger">Out of Stock</span>' : 
                '<span class="badge badge-success">' + item.on_hand_qty + ' units</span>';

            var adminBtns = isAdmin ? 
                '<a href="edit_product.php?id=' + item.id + '" class="btn btn-sm btn-secondary">Edit</a> ' +
                '<a href="delete_product.php?id=' + item.id + '" class="btn btn-sm btn-danger" onclick="return confirm(\'Delete this product?\');">Delete</a>' : '';

            return '<tr>' +
                '<td><strong>' + escapeHtml(item.name) + '</strong></td>' +
                '<td>' + escapeHtml(item.brand || '-') + '</td>' +
                '<td><span class="badge badge-rose">' + escapeHtml(item.category) + '</span></td>' +
                '<td>' + escapeHtml(item.partner_name || '-') + '</td>' +
                '<td><strong>NPR ' + parseFloat(item.cost_price).toLocaleString() + '</strong></td>' +
                '<td>' + stockBadge + '</td>' +
                '<td>' +
                '<a href="view_product.php?id=' + item.id + '" class="btn btn-sm btn-info">View</a> ' +
                '<a href="update_stock.php?id=' + item.id + '" class="btn btn-sm btn-primary">Stock</a> ' +
                adminBtns + '</td></tr>';
        }).join('');
    }
}

// Helper function to escape HTML
function escapeHtml(text) {
    if (!text) return '';
    var div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}
