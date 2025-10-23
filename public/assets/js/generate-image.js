// Image generation button event
document
    .getElementById("generate-image")
    .addEventListener("click", async function (e) {
        e.preventDefault();

        // Use the new validation function from jewelry calculator
        const validation =
            window.jewelryCalculator.validateCaratWeightsForSubmission(
                "centerStoneCarat",
                "totalCaratWeight"
            );

        if (!validation.valid) {
            Swal.fire({
                title: "Validation Error",
                text: validation.message,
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
