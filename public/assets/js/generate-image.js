// Image generation button event
document
    .getElementById("generate-image")
    .addEventListener("click", async function (e) {
        e.preventDefault();

        // Validate carat weights before proceeding
        const centerStoneCarat =
            parseFloat(document.getElementById("centerStoneCarat")?.value) || 0;
        const totalCaratWeight =
            parseFloat(document.getElementById("totalCaratWeight")?.value) || 0;

        // Check if carat weights are properly set
        if (centerStoneCarat <= 0 || totalCaratWeight <= 0) {
            Swal.fire({
                title: "Validation Error",
                text: "Please set both Center Stone Carat and Total Carat Weight values before generating an image.",
                icon: "error",
                confirmButtonText: "OK",
            });
            return;
        }

        // Check if total carat weight is smaller than center stone carat
        if (totalCaratWeight < centerStoneCarat) {
            Swal.fire({
                title: "Validation Error",
                text: "Total carat weight cannot be smaller than the center stone weight, because it already counts the center stone. Please adjust the values before generating an image.",
                icon: "error",
                confirmButtonText: "OK",
            });
            return;
        }

        const formData = window.jewelryCalculator.getFormValues("ringForm1");
        formData.ringDesign = document.getElementById("ringDesign").value;
        formData.price = document.getElementById("mainTotalPriceValue").value;
        formData.commission = document.getElementById(
            "mainCommissionValue"
        ).value;
        const outputDiv = document.getElementById("output");

        // UI loading state
        const submitButton = e.target;
        const originalButtonHTML = submitButton.innerHTML;
        const loader = document.getElementById("loader");

        // Show loader and disable button
        submitButton.innerHTML = `<span class="spinner-grow spinner-grow-sm"></span> Loading...`;
        submitButton.disabled = true;
        loader.classList.remove("d-none");

        try {
            const response = await fetch("/generate-image", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": document.querySelector(
                        'meta[name="csrf-token"]'
                    ).content,
                },
                body: JSON.stringify(formData),
            });

            const data = await response.json();

            if (data.success) {
                loader.classList.add("d-none");

                console.log(data.prompt);
                const newContent = `                    
                                                <div class="col-sm-3 px-2">
                                <div class="gallery-box-wp">
                                    <div class="w-100" style="height: 312px; overflow: hidden;">
                                        <a href="#" data-bs-toggle="modal" data-bs-target="#productDetailsModal"
                                            data-id="${data.item_id}">
                                            <img src="${data.image_path}" class="img-fluid"
                                                style="width: 100%; height: 100%; object-fit: cover;object-position: top;">
                                        </a>
                                    </div>
                                </div>
                            </div>
                    
                    
                    
                    
                    `;

                outputDiv.innerHTML = newContent + outputDiv.innerHTML;
            } else {
                outputDiv.innerHTML =
                    `<p style="color: red;">Error: ${data.message}</p>` +
                    outputDiv.innerHTML;
            }
        } catch (error) {
            console.error("Fetch error:", error);
            outputDiv.innerHTML =
                `<p style="color: red;">Error: An unexpected error occurred.</p>` +
                outputDiv.innerHTML;
        } finally {
            // Hide loader and reset button
            loader.classList.add("d-none");
            submitButton.innerHTML = originalButtonHTML;
            submitButton.disabled = false;
        }
    });
