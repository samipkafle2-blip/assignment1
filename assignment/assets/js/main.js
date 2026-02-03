/**
 * Main JavaScript for Real Estate Listing Platform
 * Implements Ajax autocomplete search functionality
 */

document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('search-input');
    const autocompleteResults = document.getElementById('autocomplete-results');
    
    if (searchInput && autocompleteResults) {
        let timeout;
        let currentRequest = null;
        
        // Handle input changes
        searchInput.addEventListener('input', function() {
            const query = this.value.trim();
            
            // Clear previous timeout
            clearTimeout(timeout);
            
            // Hide results if query is too short
            if (query.length < 2) {
                autocompleteResults.classList.remove('active');
                autocompleteResults.innerHTML = '';
                return;
            }
            
            // Debounce the search
            timeout = setTimeout(function() {
                performAutocompleteSearch(query);
            }, 300);
        });
        
        // Hide results when clicking outside
        document.addEventListener('click', function(e) {
            if (!searchInput.contains(e.target) && !autocompleteResults.contains(e.target)) {
                autocompleteResults.classList.remove('active');
            }
        });
        
        // Handle keyboard navigation
        searchInput.addEventListener('keydown', function(e) {
            const items = autocompleteResults.querySelectorAll('.autocomplete-item');
            const activeItem = autocompleteResults.querySelector('.autocomplete-item.active');
            
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                if (activeItem) {
                    activeItem.classList.remove('active');
                    const next = activeItem.nextElementSibling;
                    if (next) {
                        next.classList.add('active');
                    } else {
                        items[0]?.classList.add('active');
                    }
                } else {
                    items[0]?.classList.add('active');
                }
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                if (activeItem) {
                    activeItem.classList.remove('active');
                    const prev = activeItem.previousElementSibling;
                    if (prev) {
                        prev.classList.add('active');
                    } else {
                        items[items.length - 1]?.classList.add('active');
                    }
                } else {
                    items[items.length - 1]?.classList.add('active');
                }
            } else if (e.key === 'Enter') {
                e.preventDefault();
                if (activeItem) {
                    const link = activeItem.querySelector('a');
                    if (link) {
                        window.location.href = link.href;
                    }
                }
            } else if (e.key === 'Escape') {
                autocompleteResults.classList.remove('active');
            }
        });
    }
    
    /**
     * Perform Ajax autocomplete search
     */
    function performAutocompleteSearch(query) {
        // Cancel previous request if still pending
        if (currentRequest) {
            currentRequest.abort();
        }
        
        // Show loading state
        autocompleteResults.innerHTML = '<div class="autocomplete-item">Searching...</div>';
        autocompleteResults.classList.add('active');
        
        // Create new request
        const url = 'autocomplete.php?q=' + encodeURIComponent(query);
        currentRequest = fetch(url)
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.json();
            })
            .then(data => {
                displayAutocompleteResults(data);
                currentRequest = null;
            })
            .catch(error => {
                console.error('Autocomplete error:', error);
                autocompleteResults.innerHTML = '<div class="autocomplete-item">Error loading suggestions</div>';
                currentRequest = null;
            });
    }
    
    /**
     * Display autocomplete results
     */
    function displayAutocompleteResults(results) {
        if (results.length === 0) {
            autocompleteResults.innerHTML = '<div class="autocomplete-item">No results found</div>';
            return;
        }
        
        let html = '';
        results.forEach((item, index) => {
            html += `
                <div class="autocomplete-item ${index === 0 ? 'active' : ''}" data-id="${item.id}">
                    <a href="view.php?id=${item.id}" style="text-decoration: none; color: inherit; display: block;">
                        <div class="autocomplete-item-title">${escapeHtml(item.title)}</div>
                        <div class="autocomplete-item-location">${escapeHtml(item.location)}</div>
                        <div class="autocomplete-item-price">${escapeHtml(item.price)}</div>
                    </a>
                </div>
            `;
        });
        
        autocompleteResults.innerHTML = html;
        autocompleteResults.classList.add('active');
        
        // Add click handlers
        autocompleteResults.querySelectorAll('.autocomplete-item').forEach(item => {
            item.addEventListener('mouseenter', function() {
                autocompleteResults.querySelectorAll('.autocomplete-item').forEach(i => i.classList.remove('active'));
                this.classList.add('active');
            });
        });
    }
    
    /**
     * Escape HTML to prevent XSS
     */
    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
    
    // Auto-hide alerts after 5 seconds
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.transition = 'opacity 0.5s';
            alert.style.opacity = '0';
            setTimeout(() => {
                alert.remove();
            }, 500);
        }, 5000);
    });
});
