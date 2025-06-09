let searchInput = document.getElementById('searchMembre');
let resultsContainer = document.querySelector('.autocompletion-results');
let hiddenSelect = document.getElementById('login');
let loadingIndicator = document.querySelector('.loading-indicator');
let selectedIndex = -1;
let debounceTimer = null;

function showLoading() {
    loadingIndicator.classList.add('active');
}

function hideLoading() {
    loadingIndicator.classList.remove('active');
}

function filterUsers(searchTerm) {
    searchTerm = searchTerm.toLowerCase();
    return Array.from(hiddenSelect.options)
        .filter(option => {
            const text = option.text.toLowerCase();
            return text.includes(searchTerm);
        })
        .map(option => ({
            text: option.text,
            value: option.value
        }));
}

function displayResults(results) {
    resultsContainer.innerHTML = '';
    selectedIndex = -1;

    if (results.length > 0) {
        resultsContainer.classList.add('active');
        results.forEach((result, index) => {
            const div = document.createElement('div');
            div.className = 'autocompletion-item';
            div.textContent = result.text;
            div.dataset.value = result.value;
            div.addEventListener('click', () => selectResult(result));
            resultsContainer.appendChild(div);
        });
    } else {
        hideResults();
    }
}

function hideResults() {
    resultsContainer.classList.remove('active');
    resultsContainer.innerHTML = '';
}

function selectResult(result) {
    searchInput.value = result.text;
    hiddenSelect.value = result.value;
    hideResults();
}

function handleSearch() {
    const searchTerm = searchInput.value.trim();
    
    if (searchTerm.length < 2) {
        hideResults();
        return;
    }

    showLoading();
    
    // Simuler un délai réseau pour l'effet visuel
    setTimeout(() => {
        const results = filterUsers(searchTerm);
        displayResults(results);
        hideLoading();
    }, 200);
}

searchInput.addEventListener('input', () => {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(handleSearch, 300);
});

searchInput.addEventListener('keydown', (e) => {
    const items = resultsContainer.querySelectorAll('.autocompletion-item');
    
    if (e.key === 'ArrowDown') {
        e.preventDefault();
        if (selectedIndex < items.length - 1) {
            if (items[selectedIndex]) {
                items[selectedIndex].classList.remove('selected');
            }
            selectedIndex++;
            items[selectedIndex].classList.add('selected');
            items[selectedIndex].scrollIntoView({ block: 'nearest' });
        }
    } else if (e.key === 'ArrowUp') {
        e.preventDefault();
        if (selectedIndex > 0) {
            if (items[selectedIndex]) {
                items[selectedIndex].classList.remove('selected');
            }
            selectedIndex--;
            items[selectedIndex].classList.add('selected');
            items[selectedIndex].scrollIntoView({ block: 'nearest' });
        }
    } else if (e.key === 'Enter' && selectedIndex >= 0) {
        e.preventDefault();
        const selectedItem = items[selectedIndex];
        selectResult({
            text: selectedItem.textContent,
            value: selectedItem.dataset.value
        });
    } else if (e.key === 'Escape') {
        hideResults();
    }
});

// Cacher les résultats lors d'un clic en dehors
document.addEventListener('click', (e) => {
    if (!resultsContainer.contains(e.target) && e.target !== searchInput) {
        hideResults();
    }
}); 