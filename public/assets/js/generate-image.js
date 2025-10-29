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

            let data;
            try {
                data = await response.json();
            } catch (parseError) {
                console.error("JSON parse error:", parseError);
                throw new Error(
                    "Invalid response from server. Please try again."
                );
            }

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
                // Show error popup
                Swal.fire({
                    title: "Error!",
                    text:
                        data.message ||
                        "Failed to generate image. Please try again.",
                    icon: "error",
                    confirmButtonText: "OK",
                });
            }
        } catch (error) {
            console.error("Fetch error:", error);

            // Show error popup for different error types
            let errorMessage =
                "An unexpected error occurred. Please try again.";

            if (error instanceof TypeError && error.message.includes("fetch")) {
                errorMessage =
                    "Network error. Please check your internet connection and try again.";
            } else if (error.message) {
                errorMessage = error.message;
            }

            Swal.fire({
                title: "Error!",
                text: errorMessage,
                icon: "error",
                confirmButtonText: "OK",
            });
        } finally {
            // Hide loader and reset button
            loader.classList.add("d-none");
            submitButton.innerHTML = originalButtonHTML;
            submitButton.disabled = false;
        }
    });
