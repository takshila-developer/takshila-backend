<!-- Onboarding Modal -->
<div class="modal fade" id="onboardingModal" tabindex="-1" aria-labelledby="onboardingModalLabel" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content onboarding-modal-content">
            <div class="modal-header onboarding-header">
                <h5 class="modal-title text-white fw-bold" id="onboardingModalLabel">
                    Welcome! Let's personalize your experience
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close" id="onboarding-close-btn" style="display: none;"></button>
            </div>
            <div class="modal-body p-4">
                <!-- Progress Steps -->
                <div class="onboarding-steps mb-4">
                    <div class="step-item" data-step="1">
                        <div class="step-number">1</div>
                        <div class="step-label">Products</div>
                    </div>
                    <div class="step-line"></div>
                    <div class="step-item" data-step="2">
                        <div class="step-number">2</div>
                        <div class="step-label">Tags</div>
                    </div>
                    <div class="step-line"></div>
                    <div class="step-item" data-step="3">
                        <div class="step-number">3</div>
                        <div class="step-label">Complete</div>
                    </div>
                </div>

                <!-- Step 1: Products -->
                <div class="onboarding-step active" id="step-1">
                    <h6 class="text-white mb-3 text-center">Select products you like</h6>
                    <div id="products-container">
                        <div class="text-center py-4">
                            <div class="spinner-border text-primary" role="status"></div>
                            <p class="mt-3 text-white">Loading products...</p>
                        </div>
                    </div>
                </div>

                <!-- Step 2: Tags -->
                <div class="onboarding-step" id="step-2">
                    <h6 class="text-white mb-3 text-center">Choose your preferred tags</h6>
                    <div id="tags-container">
                        <div class="text-center py-4">
                            <div class="spinner-border text-primary" role="status"></div>
                            <p class="mt-3 text-white">Loading tags...</p>
                        </div>
                    </div>
                </div>

                <!-- Step 3: Summary -->
                <div class="onboarding-step" id="step-3">
                    <h6 class="text-white mb-3 text-center">Review your selections</h6>
                    <div id="summary-container">
                        <div class="summary-item">
                            <strong class="text-white">Products Selected:</strong>
                            <span class="badge bg-primary ms-2" id="summary-products-count">0</span>
                        </div>
                        <div class="summary-item mt-3">
                            <strong class="text-white">Tags Selected:</strong>
                            <span class="badge bg-success ms-2" id="summary-tags-count">0</span>
                        </div>
                        <div class="mt-4 text-center">
                            <p class="text-white-50">Click Complete to finish onboarding</p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer onboarding-footer">
                <button type="button" class="btn btn-skip" onclick="skipOnboarding()">Skip</button>
                <button type="button" class="btn btn-prev" id="prev-btn" onclick="prevStep()" style="display: none;">Previous</button>
                <button type="button" class="btn btn-next" id="next-btn" onclick="nextStep()">Next</button>
                <button type="button" class="btn btn-complete" id="complete-onboarding-btn" onclick="completeOnboarding()" style="display: none;">
                    Complete
                </button>
            </div>
        </div>
    </div>
</div>

<style>
    .onboarding-modal-content {
        background-color: rgba(146, 145, 142, 0.3);
        backdrop-filter: blur(6px);
        border: 1px solid #585653;
        border-radius: 15px;
    }

    .onboarding-header {
        background: linear-gradient(90deg, rgb(24 51 55) 16%, rgb(83 125 127) 80%);
        border-bottom: 1px solid #585653;
        border-radius: 15px 15px 0 0;
    }

    .onboarding-footer {
        background: rgba(146, 145, 142, 0.2);
        border-top: 1px solid #585653;
        border-radius: 0 0 15px 15px;
    }

    /* Progress Steps */
    .onboarding-steps {
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 30px;
    }

    .step-item {
        display: flex;
        flex-direction: column;
        align-items: center;
        position: relative;
    }

    .step-number {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background: rgba(124, 124, 124, 0.3);
        color: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: bold;
        border: 2px solid #585653;
        transition: all 0.3s ease;
    }

    .step-item.active .step-number {
        background: linear-gradient(90deg, rgb(24 51 55) 16%, rgb(83 125 127) 80%);
        border-color: #537d7f;
        box-shadow: 0 0 10px rgba(83, 125, 127, 0.5);
    }

    .step-item.completed .step-number {
        background: #28a745;
        border-color: #28a745;
    }

    .step-item.completed .step-number::before {
        content: '✓';
        color: #fff;
    }

    .step-label {
        margin-top: 8px;
        color: #fff;
        font-size: 12px;
        text-align: center;
    }

    .step-line {
        width: 60px;
        height: 2px;
        background: rgba(124, 124, 124, 0.3);
        margin: 0 10px;
        margin-top: -20px;
    }

    .step-item.completed + .step-line {
        background: #28a745;
    }

    /* Steps Content */
    .onboarding-step {
        display: none;
        min-height: 400px;
    }

    .onboarding-step.active {
        display: block;
    }

    /* Product Cards */
    .onboarding-product-card {
        border: 2px solid transparent;
        transition: all 0.3s ease;
        cursor: pointer;
        border-radius: 8px;
        overflow: hidden;
        background: rgba(124, 124, 124, 0.2);
        margin-bottom: 15px;
    }

    .onboarding-product-card:hover {
        transform: translateY(-3px);
        border-color: #537d7f;
    }

    .onboarding-product-card.selected {
        border-color: #537d7f;
        background: rgba(83, 125, 127, 0.3);
        box-shadow: 0 0 15px rgba(83, 125, 127, 0.4);
    }

    .onboarding-product-image {
        width: 100%;
        height: 180px;
        object-fit: cover;
    }

    .product-tags {
        display: flex;
        flex-wrap: wrap;
        gap: 5px;
        margin-top: 8px;
    }

    .product-tag {
        background: rgba(83, 125, 127, 0.3);
        color: #fff;
        padding: 3px 8px;
        border-radius: 12px;
        font-size: 10px;
        border: 1px solid rgba(83, 125, 127, 0.5);
    }

    /* Tag Selection */
    .tag-category {
        margin-bottom: 25px;
    }

    .tag-category-title {
        color: #fff;
        font-weight: 600;
        margin-bottom: 12px;
        text-transform: capitalize;
        font-size: 14px;
        padding-bottom: 8px;
        border-bottom: 1px solid rgba(255, 255, 255, 0.2);
    }

    .tag-list {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
    }

    .tag-badge {
        display: inline-block;
        padding: 8px 16px;
        border-radius: 20px;
        font-size: 13px;
        cursor: pointer;
        transition: all 0.3s ease;
        border: 2px solid transparent;
        background: rgba(124, 124, 124, 0.3);
        color: #fff;
    }

    .tag-badge:hover {
        transform: scale(1.05);
        border-color: #537d7f;
    }

    .tag-badge.selected {
        background: linear-gradient(90deg, rgb(24 51 55) 16%, rgb(83 125 127) 80%);
        border-color: #537d7f;
        color: #fff;
        font-weight: 600;
    }

    /* Buttons */
    .btn-skip,
    .btn-prev,
    .btn-next,
    .btn-complete {
        padding: 10px 25px;
        border-radius: 30px;
        font-weight: 600;
        border: none;
        transition: all 0.3s ease;
    }

    .btn-skip {
        background: rgba(124, 124, 124, 0.3);
        color: #fff;
    }

    .btn-skip:hover {
        background: rgba(124, 124, 124, 0.5);
    }

    .btn-prev {
        background: rgba(124, 124, 124, 0.3);
        color: #fff;
    }

    .btn-prev:hover {
        background: rgba(124, 124, 124, 0.5);
    }

    .btn-next,
    .btn-complete {
        background: linear-gradient(90deg, rgb(24 51 55) 16%, rgb(83 125 127) 80%);
        color: #fff;
    }

    .btn-next:hover:not(:disabled),
    .btn-complete:hover:not(:disabled) {
        opacity: 0.9;
        transform: translateY(-2px);
    }

    .btn-next:disabled,
    .btn-complete:disabled {
        opacity: 0.5;
        cursor: not-allowed;
    }

    /* Summary */
    .summary-item {
        padding: 15px;
        background: rgba(124, 124, 124, 0.2);
        border-radius: 8px;
        border: 1px solid rgba(255, 255, 255, 0.1);
    }

    /* Products Grid */
    #products-grid {
        max-height: 450px;
        overflow-y: auto;
        padding-right: 5px;
    }

    #products-grid::-webkit-scrollbar {
        width: 6px;
    }

    #products-grid::-webkit-scrollbar-track {
        background: rgba(124, 124, 124, 0.2);
        border-radius: 3px;
    }

    #products-grid::-webkit-scrollbar-thumb {
        background: rgba(83, 125, 127, 0.5);
        border-radius: 3px;
    }

    /* Tags Container */
    #tags-container {
        max-height: 450px;
        overflow-y: auto;
        padding-right: 5px;
    }

    #tags-container::-webkit-scrollbar {
        width: 6px;
    }

    #tags-container::-webkit-scrollbar-track {
        background: rgba(124, 124, 124, 0.2);
        border-radius: 3px;
    }

    #tags-container::-webkit-scrollbar-thumb {
        background: rgba(83, 125, 127, 0.5);
        border-radius: 3px;
    }
</style>

<script>
    let selectedProducts = [];
    let selectedTags = [];
    let currentStep = 1;
    let currentPage = 1;
    let isLoading = false;
    let hasMorePages = true;
    let tagsLoaded = false;

    // Initialize onboarding modal
    document.addEventListener('DOMContentLoaded', function() {
        loadSavedSelections();
        
        // Prevent modal from closing unless onboarding is complete or skipped
        const onboardingModal = document.getElementById('onboardingModal');
        if (onboardingModal) {
            onboardingModal.addEventListener('hide.bs.modal', function(event) {
                if (!window.onboardingSkipped && !window.onboardingCompleted) {
                    event.preventDefault();
                    return false;
                }
            });
        }
    });

    function showOnboardingModal() {
        const modal = new bootstrap.Modal(document.getElementById('onboardingModal'));
        modal.show();
        if (currentStep === 1) {
            loadProducts();
        }
    }

    function nextStep() {
        if (currentStep === 1) {
            // Move to step 2 (Tags)
            currentStep = 2;
            updateStepDisplay();
            if (!tagsLoaded) {
                loadTags();
            }
        } else if (currentStep === 2) {
            // Move to step 3 (Summary)
            currentStep = 3;
            updateStepDisplay();
            updateSummary();
        }
    }

    function prevStep() {
        if (currentStep === 2) {
            currentStep = 1;
            updateStepDisplay();
        } else if (currentStep === 3) {
            currentStep = 2;
            updateStepDisplay();
        }
    }

    function updateStepDisplay() {
        // Hide all steps
        document.querySelectorAll('.onboarding-step').forEach(step => {
            step.classList.remove('active');
        });

        // Show current step
        document.getElementById(`step-${currentStep}`).classList.add('active');

        // Update step indicators
        document.querySelectorAll('.step-item').forEach((item, index) => {
            const stepNum = index + 1;
            item.classList.remove('active', 'completed');
            if (stepNum < currentStep) {
                item.classList.add('completed');
            } else if (stepNum === currentStep) {
                item.classList.add('active');
            }
        });

        // Update buttons
        const prevBtn = document.getElementById('prev-btn');
        const nextBtn = document.getElementById('next-btn');
        const completeBtn = document.getElementById('complete-onboarding-btn');

        if (currentStep === 1) {
            prevBtn.style.display = 'none';
            nextBtn.style.display = 'inline-block';
            completeBtn.style.display = 'none';
            nextBtn.disabled = selectedProducts.length === 0;
        } else if (currentStep === 2) {
            prevBtn.style.display = 'inline-block';
            nextBtn.style.display = 'inline-block';
            completeBtn.style.display = 'none';
            nextBtn.disabled = selectedTags.length === 0 && selectedProducts.length === 0;
        } else if (currentStep === 3) {
            prevBtn.style.display = 'inline-block';
            nextBtn.style.display = 'none';
            completeBtn.style.display = 'inline-block';
            completeBtn.disabled = selectedProducts.length === 0 && selectedTags.length === 0;
        }
    }

    function loadProducts(page = 1) {
        if (isLoading || (!hasMorePages && page > 1)) return;
        
        isLoading = true;
        const container = document.getElementById('products-container');
        
        if (page === 1) {
            container.innerHTML = '<div class="text-center py-4"><div class="spinner-border text-primary" role="status"></div><p class="mt-3 text-white">Loading products...</p></div>';
        }

        fetch(`/onboarding/products?page=${page}&per_page=9`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    renderProducts(data.data);
                    currentPage = data.pagination.current_page;
                    hasMorePages = currentPage < data.pagination.last_page;
                    updateStepDisplay();
                } else {
                    container.innerHTML = '<div class="alert alert-danger">Failed to load products.</div>';
                }
                isLoading = false;
            })
            .catch(error => {
                console.error('Error:', error);
                container.innerHTML = '<div class="alert alert-danger">An error occurred.</div>';
                isLoading = false;
            });
    }

    function renderProducts(products) {
        const container = document.getElementById('products-container');
        
        if (currentPage === 1) {
            container.innerHTML = '<div class="row g-3" id="products-grid"></div>';
        }

        const grid = document.getElementById('products-grid');
        
        products.forEach(product => {
            const isSelected = selectedProducts.includes(product.id);
            const card = document.createElement('div');
            card.className = `col-md-4 col-sm-6`;
            card.innerHTML = `
                <div class="onboarding-product-card ${isSelected ? 'selected' : ''}" onclick="toggleProductSelection(${product.id}, this)">
                    <img src="${product.image}" alt="${product.name}" class="onboarding-product-image">
                    <div class="p-3">
                        <h6 class="text-white mb-2" style="font-size: 14px;">${product.name}</h6>
                        <p class="text-white-50 small mb-2" style="font-size: 11px;">${product.description.substring(0, 60)}...</p>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="fw-bold" style="color: #537d7f;">$${product.price.toFixed(2)}</span>
                            <span class="badge" style="background: rgba(83, 125, 127, 0.3); color: #fff;">${product.likes_count} likes</span>
                        </div>
                        <div class="product-tags">
                            ${product.tags.slice(0, 3).map(tag => `
                                <span class="product-tag">${tag.name}</span>
                            `).join('')}
                            ${product.tags.length > 3 ? `<span class="product-tag">+${product.tags.length - 3}</span>` : ''}
                        </div>
                        ${isSelected ? '<div class="mt-2"><span class="badge bg-success" style="font-size: 10px;">Selected</span></div>' : ''}
                    </div>
                </div>
            `;
            grid.appendChild(card);
        });

        // Add load more button
        if (hasMorePages && !document.querySelector('.load-more-products')) {
            const loadMoreDiv = document.createElement('div');
            loadMoreDiv.className = 'text-center mt-3 load-more-products';
            loadMoreDiv.innerHTML = `<button class="btn btn-next" onclick="loadProducts(${currentPage + 1})" style="font-size: 12px; padding: 8px 20px;">Load More</button>`;
            container.appendChild(loadMoreDiv);
        }
    }

    function toggleProductSelection(productId, element) {
        const index = selectedProducts.indexOf(productId);
        if (index > -1) {
            selectedProducts.splice(index, 1);
            element.classList.remove('selected');
            const badge = element.querySelector('.badge.bg-success');
            if (badge) badge.remove();
        } else {
            selectedProducts.push(productId);
            element.classList.add('selected');
            const badgeDiv = document.createElement('div');
            badgeDiv.className = 'mt-2';
            badgeDiv.innerHTML = '<span class="badge bg-success" style="font-size: 10px;">Selected</span>';
            element.querySelector('.p-3').appendChild(badgeDiv);
        }
        
        updateStepDisplay();
        saveSelections();
    }

    function loadTags() {
        if (tagsLoaded) return;
        
        const container = document.getElementById('tags-container');
        container.innerHTML = '<div class="text-center py-4"><div class="spinner-border text-primary" role="status"></div><p class="mt-3 text-white">Loading tags...</p></div>';

        fetch('/onboarding/tags')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    renderTags(data.data);
                    tagsLoaded = true;
                    updateStepDisplay();
                } else {
                    container.innerHTML = '<div class="alert alert-danger">Failed to load tags.</div>';
                }
            })
            .catch(error => {
                console.error('Error:', error);
                container.innerHTML = '<div class="alert alert-danger">An error occurred.</div>';
            });
    }

    function renderTags(tagsByCategory) {
        const container = document.getElementById('tags-container');
        container.innerHTML = '';

        tagsByCategory.forEach(category => {
            const categoryDiv = document.createElement('div');
            categoryDiv.className = 'tag-category';
            categoryDiv.innerHTML = `
                <div class="tag-category-title">${category.category}</div>
                <div class="tag-list">
                    ${category.tags.map(tag => {
                        const isSelected = selectedTags.includes(tag.id);
                        return `
                            <span class="tag-badge ${isSelected ? 'selected' : ''}" 
                                  onclick="toggleTagSelection(${tag.id}, this)">
                                ${tag.name}
                            </span>
                        `;
                    }).join('')}
                </div>
            `;
            container.appendChild(categoryDiv);
        });
    }

    function toggleTagSelection(tagId, element) {
        const index = selectedTags.indexOf(tagId);
        if (index > -1) {
            selectedTags.splice(index, 1);
            element.classList.remove('selected');
        } else {
            selectedTags.push(tagId);
            element.classList.add('selected');
        }
        
        updateStepDisplay();
        saveTagSelections();
    }

    function updateSummary() {
        document.getElementById('summary-products-count').textContent = selectedProducts.length;
        document.getElementById('summary-tags-count').textContent = selectedTags.length;
    }

    function saveSelections() {
        if (selectedProducts.length === 0) return;

        fetch('/onboarding/selections', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            },
            body: JSON.stringify({
                product_ids: selectedProducts
            })
        })
        .then(response => response.json())
        .then(data => {
            if (!data.success) {
                console.error('Failed to save selections:', data.message);
            }
        })
        .catch(error => {
            console.error('Error saving selections:', error);
        });
    }

    function saveTagSelections() {
        if (selectedTags.length === 0) return;

        fetch('/onboarding/tags', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            },
            body: JSON.stringify({
                tag_ids: selectedTags
            })
        })
        .then(response => response.json())
        .then(data => {
            if (!data.success) {
                console.error('Failed to save tag selections:', data.message);
            }
        })
        .catch(error => {
            console.error('Error saving tag selections:', error);
        });
    }

    function loadSavedSelections() {
        fetch('/onboarding/selections')
            .then(response => response.json())
            .then(data => {
                if (data.success && data.data.length > 0) {
                    selectedProducts = data.data.map(item => item.id);
                    updateStepDisplay();
                }
            })
            .catch(error => console.error('Error loading saved selections:', error));

        fetch('/onboarding/selected-tags')
            .then(response => response.json())
            .then(data => {
                if (data.success && data.data.length > 0) {
                    selectedTags = data.data.map(item => item.id);
                    updateStepDisplay();
                }
            })
            .catch(error => console.error('Error loading saved tags:', error));
    }

    function completeOnboarding() {
        if (selectedProducts.length === 0 && selectedTags.length === 0) {
            alert('Please select at least one product or tag before completing onboarding.');
            return;
        }

        const completeBtn = document.getElementById('complete-onboarding-btn');
        completeBtn.disabled = true;
        completeBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Processing...';

        fetch('/onboarding/complete', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            },
            body: JSON.stringify({
                tag_ids: selectedTags
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                window.onboardingCompleted = true;
                const modal = bootstrap.Modal.getInstance(document.getElementById('onboardingModal'));
                if (modal) {
                    modal.hide();
                }
                setTimeout(() => {
                    window.location.reload();
                }, 500);
            } else {
                alert('Failed to complete onboarding: ' + data.message);
                completeBtn.disabled = false;
                completeBtn.innerHTML = 'Complete';
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred. Please try again.');
            completeBtn.disabled = false;
            completeBtn.innerHTML = 'Complete';
        });
    }

    function skipOnboarding() {
        if (confirm('Are you sure you want to skip onboarding? You can complete it later from your profile.')) {
            window.onboardingSkipped = true;
            const closeBtn = document.getElementById('onboarding-close-btn');
            if (closeBtn) {
                closeBtn.style.display = 'block';
            }
            const modal = bootstrap.Modal.getInstance(document.getElementById('onboardingModal'));
            if (modal) {
                modal.hide();
            }
        }
    }

    // Export function to show modal from other pages
    window.showOnboardingModal = showOnboardingModal;
</script>
