/**
 * Centralized Jewelry Calculator
 * Handles all price calculations and form interactions for jewelry design
 */

class JewelryCalculator {
    constructor() {
        this.qualityOptions = {};
        this.isInitialized = false;
        this.init();
    }

    /**
     * Initialize the calculator
     */
    async init() {
        try {
            await this.loadQualityOptions();
            this.isInitialized = true;
        } catch (error) {
            console.error("Failed to initialize Jewelry Calculator:", error);
        }
    }

    /**
     * Load quality options from API
     */
    async loadQualityOptions() {
        try {
            const response = await fetch("/api/quality-options");
            this.qualityOptions = await response.json();
        } catch (error) {
            console.error("Failed to load quality options:", error);
            // Fallback quality options
            this.qualityOptions = {
                good: { label: "Good", price: 24 },
                premium: { label: "Premium", price: 650 },
                excellent: { label: "Excellent", price: 800 },
            };
        }
    }

    /**
     * Get form values from any form by ID
     */
    getFormValues(formId) {
        const form = document.getElementById(formId);
        if (!form) return {};

        const formData = new FormData(form);
        const result = {};
        for (let [key, value] of formData.entries()) {
            result[key] = value;
        }

        return result;
    }

    /**
     * Calculate price for given form data
     */
    async calculatePrice(data) {
        try {
            const queryString = new URLSearchParams(data).toString();
            const response = await fetch(`/calculate-price?${queryString}`);
            const result = await response.json();

            if (response.ok) {
                return result;
            } else {
                throw new Error(result.error || "Calculation failed");
            }
        } catch (error) {
            console.error("Price calculation error:", error);
            return {
                totalPrice: 0,
                commission: 0,
                error: error.message,
            };
        }
    }

    /**
     * Update price display elements
     */
    updatePriceDisplay(data, selectors = {}) {
        const {
            priceSelector = ".mainTotalPriceValue",
            commissionSelector = ".mainCommissionValue",
            priceHiddenSelector = "#mainTotalPriceValue",
            commissionHiddenSelector = "#mainCommissionValue",
        } = selectors;

        // Update display elements
        const priceElements = document.querySelectorAll(priceSelector);
        const commissionElements =
            document.querySelectorAll(commissionSelector);

        priceElements.forEach((element) => {
            if (element.tagName === "INPUT") {
                element.value = data.totalPrice.toFixed(2);
            } else {
                element.innerHTML = `$${data.totalPrice.toFixed(2)}`;
            }
        });

        commissionElements.forEach((element) => {
            if (element.tagName === "INPUT") {
                element.value = data.commission.toFixed(2);
            } else {
                element.innerHTML = `$${data.commission.toFixed(2)}`;
            }
        });

        // Update hidden inputs
        const priceHidden = document.querySelector(priceHiddenSelector);
        const commissionHidden = document.querySelector(
            commissionHiddenSelector
        );

        if (priceHidden) priceHidden.value = data.totalPrice.toFixed(2);
        if (commissionHidden)
            commissionHidden.value = data.commission.toFixed(2);
    }

    /**
     * Update modal attributes display
     */
    updateModalAttributes(data) {
        const attrElements = {
            attrGoldType: data.goldType || "Rose",
            attrGoldKarat: data.goldKarat || "10K",
            attrRingSize: data.ringSize || "-",
            attrDiamondShape: data.diamondShape || "Round",
            attrQuality: data.quality || "Good",
            attrCenterStoneCarat: data.centerStoneCarat || "-",
            attrTotalCaratWeight: data.totalCaratWeight || "-",
        };

        Object.entries(attrElements).forEach(([id, value]) => {
            const element = document.getElementById(id);
            if (element) {
                element.textContent = value;
            }
        });
    }

    /**
     * Validate carat weights - Non-intrusive validation that allows typing
     */
    validateCaratWeights(
        centerStoneId = "centerStoneCarat",
        totalCaratId = "totalCaratWeight",
        errorId = null
    ) {
        const centerStoneInput = document.getElementById(centerStoneId);
        const totalCaratInput = document.getElementById(totalCaratId);
        const errorDiv = errorId ? document.getElementById(errorId) : null;

        if (!centerStoneInput || !totalCaratInput) return true;

        const centerStoneCarat = parseFloat(centerStoneInput.value) || 0;
        const totalCaratWeight = parseFloat(totalCaratInput.value) || 0;

        // Only validate if both values are positive (user has entered something)
        if (centerStoneCarat > 0 && totalCaratWeight > 0) {
            if (totalCaratWeight < centerStoneCarat) {
                // Show error message but DON'T auto-correct the value
                if (errorDiv) {
                    errorDiv.style.display = "block";
                }

                // Add visual error styling
                totalCaratInput.classList.add("is-invalid");
                totalCaratInput.classList.remove("is-valid");

                return false;
            } else {
                // Hide error and show success styling
                if (errorDiv) {
                    errorDiv.style.display = "none";
                }

                // Add success styling
                totalCaratInput.classList.add("is-valid");
                totalCaratInput.classList.remove("is-invalid");

                return true;
            }
        } else {
            // Hide error when values are empty or zero
            if (errorDiv) {
                errorDiv.style.display = "none";
            }

            // Remove all styling when empty
            totalCaratInput.classList.remove("is-invalid", "is-valid");

            return true; // Allow empty values during typing
        }
    }

    /**
     * Strict validation for form submission - prevents submission if invalid
     */
    validateCaratWeightsForSubmission(
        centerStoneId = "centerStoneCarat",
        totalCaratId = "totalCaratWeight"
    ) {
        const centerStoneInput = document.getElementById(centerStoneId);
        const totalCaratInput = document.getElementById(totalCaratId);

        if (!centerStoneInput || !totalCaratInput) {
            return { valid: false, message: "Carat weight inputs not found" };
        }

        const centerStoneCarat = parseFloat(centerStoneInput.value) || 0;
        const totalCaratWeight = parseFloat(totalCaratInput.value) || 0;

        // Check if values are set
        if (centerStoneCarat <= 0 || totalCaratWeight <= 0) {
            return {
                valid: false,
                message:
                    "Please set both Center Stone Carat and Total Carat Weight values before proceeding.",
            };
        }

        // Check if total carat weight is smaller than center stone carat
        if (totalCaratWeight < centerStoneCarat) {
            return {
                valid: false,
                message:
                    "Total carat weight cannot be smaller than the center stone weight, because it already counts the center stone. Please adjust the values before proceeding.",
            };
        }

        return { valid: true };
    }

    /**
     * Setup quality slider for a form
     */
    setupQualitySlider(options = {}) {
        const {
            sliderId = "qualityRange",
            hiddenId = "qualityHidden",
            displayId = "qualityValue",
            labelsId = "qualityLabels",
        } = options;

        const slider = document.getElementById(sliderId);
        const hiddenInput = document.getElementById(hiddenId);
        const displayElement = document.getElementById(displayId);
        const labelsContainer = document.getElementById(labelsId);

        if (!slider) return;

        const qualityMap = ["good", "premium", "excellent"];

        // Update labels with prices
        if (labelsContainer && this.qualityOptions) {
            const labels = labelsContainer.querySelectorAll("li");
            let i = 0;
            for (const key of Object.keys(this.qualityOptions)) {
                if (labels[i] && this.qualityOptions[key]) {
                    const labelText = this.qualityOptions[key].label;
                    const price = this.qualityOptions[key].price;
                    labels[i].textContent = `${labelText} ($${price}/carat)`;
                }
                i++;
            }
        }

        // Set default values
        slider.value = 0;
        if (hiddenInput) hiddenInput.value = "good";
        if (displayElement) displayElement.textContent = "Good";

        // Add event listener
        slider.addEventListener("input", () => {
            const selected = qualityMap[slider.value];
            if (hiddenInput) hiddenInput.value = selected;
            if (displayElement) {
                displayElement.textContent =
                    selected.charAt(0).toUpperCase() + selected.slice(1);
            }
        });
    }

    /**
     * Setup quality radio buttons for a form
     */
    setupQualityRadios() {
        if (!this.qualityOptions) return;

        // Map quality keys to radio button IDs and values
        const qualityMapping = {
            good: { id: "quality-good", value: "good" },
            premium: { id: "quality-premium", value: "premium" },
            excellent: { id: "quality-excellent", value: "excellent" },
        };

        // Update radio button labels with prices
        Object.keys(this.qualityOptions).forEach((key) => {
            const mapping = qualityMapping[key];
            if (!mapping) return;

            let label = document.getElementById(mapping.id);

            // If the exact ID doesn't exist, try alternative IDs
            if (!label) {
                const alternativeIds = [
                    `quality-${key.replace("_", "-")}`,
                    `quality-moissanites`, // Legacy ID
                    `quality-lab-diamond-premium`, // Legacy ID
                    `quality-lab-diamond-excellent`, // Legacy ID
                ];

                for (const altId of alternativeIds) {
                    label = document.getElementById(altId);
                    if (label) break;
                }
            }

            if (label && this.qualityOptions[key]) {
                const labelText = this.qualityOptions[key].label;
                const price = this.qualityOptions[key].price;

                // Update the label text
                const textNode = label.childNodes[0];
                if (textNode && textNode.nodeType === Node.TEXT_NODE) {
                    textNode.textContent = `${labelText} ($${price}/carat)`;
                } else {
                    label.innerHTML = label.innerHTML.replace(
                        /^[^<]*/,
                        `${labelText} ($${price}/carat)`
                    );
                }

                // Update the radio button value to match our quality system
                const radioInput = label.querySelector('input[type="radio"]');
                if (radioInput) {
                    radioInput.value = mapping.value;
                }
            }
        });
    }

    /**
     * Bind events to a form
     */
    bindFormEvents(formId, callback) {
        const form = document.getElementById(formId);
        if (!form) return;

        form.querySelectorAll("input, select").forEach((element) => {
            element.addEventListener("input", callback);
            element.addEventListener("change", callback);
        });
    }

    /**
     * Setup ring size options
     */
    setupRingSizeOptions(selectId = "ringSize") {
        const select = document.getElementById(selectId);
        if (!select || select.children.length > 0) return; // Skip if already populated

        for (let i = 3; i <= 13.5; i += 0.5) {
            const option = document.createElement("option");
            const value = i.toFixed(1);
            option.value = value;
            option.textContent = value;
            select.appendChild(option);
        }
    }

    /**
     * Calculate and update form 1 (Home page main form)
     */
    async calculateForm1() {
        const data = this.getFormValues("ringForm1");
        const result = await this.calculatePrice(data);

        this.updatePriceDisplay(result, {
            priceSelector: ".div-wrapper .mainTotalPriceValue",
            commissionSelector: ".div-wrapper .mainCommissionValue",
        });

        // Update display with labels
        const priceElement = document.querySelector(
            ".div-wrapper .mainTotalPriceValue"
        );
        const commissionElement = document.querySelector(
            ".div-wrapper .mainCommissionValue"
        );

        if (priceElement) {
            priceElement.innerHTML = `Price: <strong>$${result.totalPrice.toFixed(
                2
            )}</strong>`;
        }
        if (commissionElement) {
            commissionElement.innerHTML = `Commission: <strong>$${result.commission.toFixed(
                2
            )}</strong>`;
        }
    }

    /**
     * Calculate and update form 2 (Modal form)
     */
    async calculateForm2() {
        const data = this.getFormValues("ringForm2");
        const result = await this.calculatePrice(data);

        // Update attributes display
        this.updateModalAttributes(data);

        // Update price display
        this.updatePriceDisplay(result, {
            priceSelector: ".table-wrapper .mainTotalPriceValue",
            commissionSelector: ".table-wrapper .mainCommissionValue",
        });
    }

    /**
     * Initialize calculator for home page
     */
    initHomePage() {
        if (!this.isInitialized) {
            setTimeout(() => this.initHomePage(), 100);
            return;
        }

        // Setup quality slider
        this.setupQualitySlider();

        // Setup ring size options
        this.setupRingSizeOptions();

        // Setup form 1 events
        this.bindFormEvents("ringForm1", () => this.calculateForm1());

        // Setup form 2 events
        this.bindFormEvents("ringForm2", () => this.calculateForm2());

        // Setup carat weight validation
        const centerStoneInput = document.getElementById("centerStoneCarat");
        const totalCaratInput = document.getElementById("totalCaratWeight");

        if (centerStoneInput) {
            centerStoneInput.addEventListener("input", () => {
                this.validateCaratWeights(
                    "centerStoneCarat",
                    "totalCaratWeight",
                    "totalCaratWeightError"
                );
            });
        }

        if (totalCaratInput) {
            totalCaratInput.addEventListener("input", () => {
                this.validateCaratWeights(
                    "centerStoneCarat",
                    "totalCaratWeight",
                    "totalCaratWeightError"
                );
            });
        }

        // Setup modal carat weight validation
        const centerStoneModalInput = document.getElementById(
            "centerStoneCaratModal"
        );
        const totalCaratModalInput = document.getElementById(
            "totalCaratWeightModal"
        );

        if (centerStoneModalInput) {
            centerStoneModalInput.addEventListener("input", () => {
                this.validateCaratWeights(
                    "centerStoneCaratModal",
                    "totalCaratWeightModal",
                    "totalCaratWeightErrorModal"
                );
            });
        }

        if (totalCaratModalInput) {
            totalCaratModalInput.addEventListener("input", () => {
                this.validateCaratWeights(
                    "centerStoneCaratModal",
                    "totalCaratWeightModal",
                    "totalCaratWeightErrorModal"
                );
            });
        }

        // Setup modal quality slider
        this.setupQualitySlider({
            sliderId: "qualityRangeModal",
            hiddenId: "qualityValueModal",
            displayId: "attrQuality",
            labelsId: "qualityLabelsModal",
        });

        // Initial calculations
        this.calculateForm1();
        this.calculateForm2();
    }

    /**
     * Initialize calculator for community page
     */
    initCommunityPage() {
        if (!this.isInitialized) {
            setTimeout(() => this.initCommunityPage(), 100);
            return;
        }

        // Setup quality radio buttons
        this.setupQualityRadios();

        // Setup ring size options
        this.setupRingSizeOptions();

        // Setup form events
        this.bindFormEvents("ringForm2", () => this.calculateForm2());

        // Setup carat weight validation
        const centerStoneInput = document.getElementById("centerStoneCarat");
        const totalCaratInput = document.getElementById("totalCaratWeight");

        if (centerStoneInput) {
            centerStoneInput.addEventListener("input", () => {
                this.validateCaratWeights();
            });
        }

        if (totalCaratInput) {
            totalCaratInput.addEventListener("input", () => {
                this.validateCaratWeights();
            });
        }

        // Initial calculation
        this.calculateForm2();
    }
}

// Create global instance
window.jewelryCalculator = new JewelryCalculator();

// Auto-initialize based on page
document.addEventListener("DOMContentLoaded", () => {
    // Wait for calculator to be ready
    const initPage = () => {
        if (!window.jewelryCalculator.isInitialized) {
            setTimeout(initPage, 100);
            return;
        }

        // Detect page type and initialize accordingly
        if (document.getElementById("ringForm1")) {
            // Home page - has both forms
            window.jewelryCalculator.initHomePage();
        } else if (window.location.pathname.includes("/community")) {
            // Community page - has post design modal
            window.jewelryCalculator.initCommunityPage();
        } else if (document.getElementById("ringForm2")) {
            // Any page with post design modal (my-activity, orders, etc.)
            console.log("Post Design Modal detected - initializing calculator");
            window.jewelryCalculator.bindFormEvents("ringForm2", () =>
                window.jewelryCalculator.calculateForm2()
            );
            window.jewelryCalculator.calculateForm2();

            // Setup quality slider for modal
            window.jewelryCalculator.setupQualitySlider({
                sliderId: "qualityRangeModal",
                hiddenId: "qualityValueModal",
                displayId: "attrQuality",
                labelsId: "qualityLabelsModal",
            });

            // Setup ring size options
            window.jewelryCalculator.setupRingSizeOptions("ringSize");

            // Setup carat weight validation for modal
            const centerStoneModalInput = document.getElementById(
                "centerStoneCaratModal"
            );
            const totalCaratModalInput = document.getElementById(
                "totalCaratWeightModal"
            );

            if (centerStoneModalInput) {
                centerStoneModalInput.addEventListener("input", () => {
                    window.jewelryCalculator.validateCaratWeights(
                        "centerStoneCaratModal",
                        "totalCaratWeightModal",
                        "totalCaratWeightErrorModal"
                    );
                });
            }

            if (totalCaratModalInput) {
                totalCaratModalInput.addEventListener("input", () => {
                    window.jewelryCalculator.validateCaratWeights(
                        "centerStoneCaratModal",
                        "totalCaratWeightModal",
                        "totalCaratWeightErrorModal"
                    );
                });
            }
        }
    };

    initPage();
});
