@extends('layouts.app')

@section('content')
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-10">
                <div class="card shadow-sm"
                    style="border: 1px solid #938d81; background: linear-gradient(180deg, rgba(255, 255, 255, 0.10) 3.25%, rgba(255, 255, 255, 0.04) 96.75%); backdrop-filter: blur(27px);">
                    <div class="card-header text-white"
                        style="background: linear-gradient(135deg, #36595c 0%, #406a6c 50%, #6f8d8c 100%); border-bottom: 2px solid #938d81;">
                        <h1 class="h3 mb-0">
                            Terms and Conditions
                        </h1>
                        <p class="mb-0 mt-2" style="color: #e2e2e2;">Last updated: August, 2025</p>
                    </div>
                    <div class="card-body p-4" style="background: rgba(255, 255, 255, 0.05);">

                        <div class="mb-4">
                            <h2 class="h4" style="color: #36595c; border-left: 4px solid #6f8d8c; padding-left: 15px;">
                                1. Acceptance of Terms and Eligibility</h2>
                            <p style="color: #4d4d4d;">By accessing or using Takshila’s website and services (collectively,
                                the “Services”), you agree to be bound by these Terms and Conditions (“Terms”). These Terms
                                form a legal agreement between you (“you” or “User”) and Takshila, Inc. (“Takshila,” “we,”
                                “us,” or “our”). Please read them carefully before using our Services.</p>
                            <ul style="color: #5f5a5a;">
                                <li><strong>Age Requirement:</strong> The Services are intended for users who are at least
                                    18 years old (or the age of legal majority in your jurisdiction). By using Takshila, you
                                    represent that you meet this age requirement. If you are under 18, you may use the
                                    Services only with involvement and consent of a parent or guardian.</li>
                                <li><strong>Compliance with Laws:</strong> You agree to use the Services only for lawful
                                    purposes and in compliance with all applicable laws and regulations. You may not use the
                                    site or our products for any illegal or unauthorized purpose, including violations of
                                    copyright, export, or consumer protection laws.</li>
                                <li><strong>Geographic Reach:</strong> Takshila is based in the United States and primarily
                                    serves U.S. customers but welcomes global users. You are responsible for ensuring your
                                    use complies with local laws if accessing from outside the U.S.</li>
                                <li><strong>Changes & Updates:</strong> Takshila may update these Terms at any time. Updated
                                    Terms will be posted on our website with the “Last Updated” date. Your continued use
                                    after changes constitutes acceptance of the revised Terms.</li>
                            </ul>
                        </div>

                        <div class="mb-4">
                            <h2 class="h4" style="color: #36595c; border-left: 4px solid #6f8d8c; padding-left: 15px;">
                                2. Accounts and Access</h2>
                            <p style="color: #4d4d4d;">Certain functionalities require account registration, while some
                                features can be used without an account.</p>
                            <ul style="color: #5f5a5a;">
                                <li><strong>Account Creation:</strong> You may browse some features without an account, but
                                    saving designs, uploading content, or earning commissions requires registration. You
                                    agree to provide truthful, current, and complete information and not to use false
                                    identities.</li>
                                <li><strong>Account Security:</strong> You are responsible for maintaining the
                                    confidentiality of your login credentials and all activities under your account. Notify
                                    us immediately of unauthorized use.</li>
                                <li><strong>No Fees for Basic Use:</strong> Currently, no registration or subscription fees
                                    are charged for basic access, but Takshila may introduce fees or premium services in the
                                    future with notice.</li>
                                <li><strong>Account Termination:</strong> We may suspend or terminate your account at our
                                    discretion for violations, fraud, or misuse. You may terminate your account by
                                    contacting us, but prior obligations (e.g., payments) remain.</li>
                            </ul>
                        </div>

                        <div class="mb-4">
                            <h2 class="h4" style="color: #36595c; border-left: 4px solid #6f8d8c; padding-left: 15px;">
                                3. Third-Party Platforms and Services</h2>
                            <p style="color: #4d4d4d;">Takshila integrates with third-party services to provide our
                                platform.</p>
                            <ul style="color: #5f5a5a;">
                                <li><strong>E-commerce Platform:</strong> Our store is hosted on a third-party platform
                                    (e.g., Shopify), and you agree to comply with their applicable terms.</li>
                                <li><strong>Third-Party Payment Processors:</strong> Payments are processed by third-party
                                    gateways (e.g., Stripe, PayPal). You authorize charges to your payment method, and their
                                    terms apply.</li>
                                <li><strong>Third-Party AI Services:</strong> AI design features use third-party generative
                                    AI models. Takshila does not warrant their availability, accuracy, or output.</li>
                                <li><strong>Third-Party Artisans and Suppliers:</strong> Jewelry is crafted by third-party
                                    artisans. We strive for quality but are not liable for delays or variations beyond our
                                    control.</li>
                                <li><strong>Third-Party Links:</strong> Links to third-party sites are for convenience, and
                                    Takshila is not responsible for their content or practices.</li>
                            </ul>
                        </div>

                        <div class="mb-4">
                            <h2 class="h4" style="color: #36595c; border-left: 4px solid #6f8d8c; padding-left: 15px;">
                                4. Offerings and Order Process</h2>
                            <p style="color: #4d4d4d;">Takshila provides custom and catalog jewelry products and design
                                services.</p>
                            <ul style="color: #5f5a5a;">
                                <li><strong>Product Descriptions:</strong> We aim for accurate descriptions and images, but
                                    minor variations may occur. Descriptions are for informational purposes and not
                                    guaranteed error-free.</li>
                                <li><strong>Design Services:</strong> Our platform offers AI-generated and community
                                    designs. Final products may vary slightly from renderings due to manufacturing
                                    constraints.</li>
                                <li><strong>Placing an Order:</strong> Orders are offers to purchase, accepted only upon our
                                    confirmation and full payment. We may decline orders at our discretion.</li>
                                <li><strong>Right to Refuse or Cancel:</strong> We may refuse or cancel orders for reasons
                                    like payment issues, fraud, or errors, with refunds for declined orders.</li>
                                <li><strong>Availability:</strong> Products are subject to availability, and we may
                                    discontinue items or limit quantities.</li>
                                <li><strong>Pre-Orders and Quotes:</strong> Quotes are estimates and may be adjusted before
                                    order confirmation due to market changes.</li>
                            </ul>
                        </div>

                        <div class="mb-4">
                            <h2 class="h4" style="color: #36595c; border-left: 4px solid #6f8d8c; padding-left: 15px;">
                                5. Pricing and Payment Terms</h2>
                            <p style="color: #4d4d4d;">Pricing and payment are handled as follows:</p>
                            <ul style="color: #5f5a5a;">
                                <li><strong>Currency and Taxes:</strong> Prices are in USD, excluding taxes or duties, which
                                    are added at checkout or are your responsibility.</li>
                                <li><strong>Dynamic Pricing:</strong> Prices reflect real-time factors like materials and
                                    labor costs and may change until order confirmation.</li>
                                <li><strong>Payment Process:</strong> You must provide a valid payment method, authorizing
                                    Takshila and processors to charge the full amount.</li>
                                <li><strong>Payment Timing:</strong> Charges occur at order placement for custom orders.
                                    Failed payments may lead to order cancellation.</li>
                                <li><strong>Third-Party Fees:</strong> You are responsible for bank or provider fees.</li>
                                <li><strong>Security:</strong> Payments are processed securely, but internet transmission
                                    risks remain yours.</li>
                                <li><strong>Failed Charges:</strong> You must resolve declined payments or return products,
                                    covering associated costs.</li>
                                <li><strong>Promotions and Discounts:</strong> Promotions are subject to terms and may be
                                    withdrawn if misused.</li>
                            </ul>
                        </div>

                        <div class="mb-4">
                            <h2 class="h4" style="color: #36595c; border-left: 4px solid #6f8d8c; padding-left: 15px;">
                                6. Shipping and Delivery</h2>
                            <p style="color: #4d4d4d;">Shipping details for Takshila orders include:</p>
                            <ul style="color: #5f5a5a;">
                                <li><strong>Shipping Locations:</strong> We primarily ship within the U.S. but aim to expand
                                    globally. Check our shipping policy for international terms.</li>
                                <li><strong>Delivery Times:</strong> Timelines are estimates, and delays may occur due to
                                    design complexity or carrier issues.</li>
                                <li><strong>Shipping Carriers and Costs:</strong> Costs and options are shown at checkout.
                                    Free shipping may have conditions.</li>
                                <li><strong>Risk of Loss:</strong> Risk passes to you upon delivery. Notify us immediately
                                    of loss or damage for insured shipments.</li>
                                <li><strong>International Shipments:</strong> You are responsible for import duties and
                                    customs fees.</li>
                                <li><strong>Incorrect Addresses:</strong> Ensure accurate addresses; additional fees may
                                    apply for re-delivery.</li>
                                <li><strong>Notification of Delivery Issues:</strong> Report issues within 5 business days
                                    of delivery.</li>
                            </ul>
                        </div>

                        <div class="mb-4">
                            <h2 class="h4" style="color: #36595c; border-left: 4px solid #6f8d8c; padding-left: 15px;">
                                7. Custom and Personalized Orders</h2>
                            <p style="color: #4d4d4d;">Custom jewelry orders have special terms:</p>
                            <ul style="color: #5f5a5a;">
                                <li><strong>Definition of Personalized Products:</strong> Includes AI-generated,
                                    user-uploaded, community-sourced designs, or modified catalog items.</li>
                                <li><strong>One-of-a-Kind Creation:</strong> Personalized items are final sale,
                                    non-returnable, and non-cancelable once production begins.</li>
                                <li><strong>Exceptional Cancellation/Return Policy:</strong> Rare cancellations or returns
                                    may incur deductions for costs incurred.</li>
                                <li><strong>Changes to Custom Orders:</strong> Changes after approval may incur fees or be
                                    impossible if production has started.</li>
                                <li><strong>Representation of Designs:</strong> Final products may vary slightly from
                                    concepts due to manufacturing. Minor deviations are not defects.</li>
                                <li><strong>No Implied Approval of Design Legality:</strong> Acceptance of a design does not
                                    confirm its legality; you are responsible for IP compliance.</li>
                                <li><strong>CAD Model Approval Process:</strong> Custom orders require CAD model approval
                                    before production. No changes are allowed post-approval.</li>
                            </ul>
                        </div>

                        <div class="mb-4">
                            <h2 class="h4" style="color: #36595c; border-left: 4px solid #6f8d8c; padding-left: 15px;">
                                8. Returns, Refunds, and Exchanges</h2>
                            <p style="color: #4d4d4d;">Our return policy varies by product type:</p>
                            <ul style="color: #5f5a5a;">
                                <li><strong>Standard Products:</strong> Limited standard items may be returned within a
                                    specified period if unused and undamaged.</li>
                                <li><strong>Made-to-Order Items:</strong> Custom items are non-returnable unless defective
                                    or incorrect.</li>
                                <li><strong>Manufacturing Defects or Errors:</strong> Report defects within 5 days for
                                    repair, replacement, or refund.</li>
                                <li><strong>Return Shipping Charges:</strong> We cover shipping for defects; otherwise, you
                                    are responsible.</li>
                                <li><strong>Condition of Returned Items:</strong> Items must be unused and unaltered for
                                    returns.</li>
                                <li><strong>Refund Processing:</strong> Refunds are processed to the original payment method
                                    within 5-7 business days.</li>
                                <li><strong>Exchanges:</strong> Exchanges are treated as returns and new purchases.</li>
                                <li><strong>No Refund on Digital/Service Fees:</strong> Service fees, if introduced, are
                                    non-refundable once rendered.</li>
                                <li><strong>Your Legal Rights:</strong> Statutory consumer rights may apply, especially for
                                    EU customers, but custom items are often exempt.</li>
                            </ul>
                        </div>

                        <div class="mb-4">
                            <h2 class="h4" style="color: #36595c; border-left: 4px solid #6f8d8c; padding-left: 15px;">
                                9. User-Generated Content and Designs</h2>
                            <p style="color: #4d4d4d;">Content you submit to Takshila is governed as follows:</p>
                            <ul style="color: #5f5a5a;">
                                <li><strong>User Content Definition:</strong> Includes designs, images, text, and other
                                    submissions.</li>
                                <li><strong>Your Ownership:</strong> You retain ownership of your original content.</li>
                                <li><strong>License to Takshila:</strong> You grant us a non-exclusive, worldwide license to
                                    use, modify, and distribute your content for Services.</li>
                                <li><strong>User Content Guidelines:</strong> Content must be original, non-infringing, and
                                    not offensive or unlawful.</li>
                                <li><strong>Content Moderation and Removal:</strong> We may remove content violating these
                                    Terms without notice.</li>
                                <li><strong>Reporting Infringement:</strong> Notify us of IP violations via our DMCA
                                    process.</li>
                                <li><strong>User Content Is Not Confidential:</strong> Publicly posted content is visible to
                                    others; protect sensitive designs.</li>
                                <li><strong>Retention and Backup:</strong> We may retain content for legal purposes but are
                                    not obligated to store it.</li>
                                <li><strong>Feedback:</strong> Feedback you provide can be used freely by Takshila.</li>
                            </ul>
                        </div>

                        <div class="mb-4">
                            <h2 class="h4" style="color: #36595c; border-left: 4px solid #6f8d8c; padding-left: 15px;">
                                10. Special Terms for Designers (Community Marketplace)</h2>
                            <p style="color: #4d4d4d;">Designers uploading designs for sale have additional terms:</p>
                            <ul style="color: #5f5a5a;">
                                <li><strong>Designer Role:</strong> Designers earn commissions or royalties when their
                                    designs sell.</li>
                                <li><strong>Commission:</strong> Takshila sets commission rates, which may change with
                                    notice.</li>
                                <li><strong>Royalties:</strong> Designers may set royalties, subject to caps for
                                    marketability.</li>
                                <li><strong>Payouts and Fees:</strong> Earnings are paid periodically after sales are final,
                                    with possible transaction fee deductions.</li>
                                <li><strong>Accounting and Taxes:</strong> Designers are responsible for taxes on earnings.
                                </li>
                                <li><strong>Design Approval and Removal:</strong> Designs must meet quality standards and
                                    may be removed at our discretion.</li>
                                <li><strong>Changes to Marketplace Service:</strong> We may modify or discontinue the
                                    marketplace with notice.</li>
                                <li><strong>No Employment or Partnership:</strong> Designers are independent creators, not
                                    employees.</li>
                                <li><strong>Commission Adjustments and Chargebacks:</strong> Breaches may lead to withheld
                                    payouts or liability for costs.</li>
                                <li><strong>Marketing and Promotion:</strong> We may promote your designs with attribution.
                                </li>
                                <li><strong>Community Conduct:</strong> Interactions must be professional; off-platform
                                    dealings are prohibited.</li>
                                <li><strong>Payout Information, Compliance, and Withholding Rights:</strong> Provide
                                    required payment and tax information; non-compliance may delay or cancel payouts.</li>
                            </ul>
                        </div>

                        <div class="mb-4">
                            <h2 class="h4" style="color: #36595c; border-left: 4px solid #6f8d8c; padding-left: 15px;">
                                11. Intellectual Property Rights</h2>
                            <p style="color: #4d4d4d;">Takshila and third-party IP is protected as follows:</p>
                            <ul style="color: #5f5a5a;">
                                <li><strong>Takshila’s Intellectual Property:</strong> Our content, logos, and software are
                                    protected by copyright and trademark laws.</li>
                                <li><strong>Use of Takshila Marks:</strong> You may not use our marks without permission.
                                </li>
                                <li><strong>Third-Party IP on the Site:</strong> Third-party content is used under license
                                    and must be respected.</li>
                                <li><strong>No License by Implication:</strong> No IP rights are granted except as stated.
                                </li>
                                <li><strong>Feedback IP:</strong> Feedback can be used freely by Takshila.</li>
                            </ul>
                        </div>

                        <div class="mb-4">
                            <h2 class="h4" style="color: #36595c; border-left: 4px solid #6f8d8c; padding-left: 15px;">
                                12. Privacy and Data Protection</h2>
                            <p style="color: #4d4d4d;">Your personal information is handled per our Privacy Policy.</p>
                            <ul style="color: #5f5a5a;">
                                <li><strong>Privacy Policy:</strong> Governs data collection, use, and protection.</li>
                                <li><strong>GDPR and International Users:</strong> We comply with applicable data protection
                                    laws.</li>
                                <li><strong>CCPA:</strong> California residents have specific privacy rights.</li>
                                <li><strong>Data Security:</strong> We use reasonable security measures, but transmission
                                    risks remain.</li>
                                <li><strong>Data Retention:</strong> Data is retained as needed for legal and operational
                                    purposes.</li-AP <li><strong>AI Design Data:</strong> AI prompts and designs may be
                                    stored and processed by third parties.</li>
                                <li><strong>Cookies and Tracking:</strong> We use cookies per our Privacy Policy.</li>
                                <li><strong>Children’s Privacy:</strong> Services are not for children under 13.</li>
                            </ul>
                        </div>

                        <div class="mb-4">
                            <h2 class="h4" style="color: #36595c; border-left: 4px solid #6f8d8c; padding-left: 15px;">
                                13. Disclaimers of Warranties</h2>
                            <p style="color: #4d4d4d;">Services and products are provided with limited warranties:</p>
                            <ul style="color: #5f5a5a;">
                                <li><strong>As-Is Service:</strong> Services are provided “AS IS” without guarantees of
                                    continuity or security.</li>
                                <li><strong>Product Warranties:</strong> We guarantee material specifications; other
                                    warranties are disclaimed.</li>
                                <li><strong>No Guarantee of Design Outcomes:</strong> AI designs may not be unique or
                                    suitable.</li>
                                <li><strong>Third-Party Services & Content:</strong> No warranties for third-party services
                                    or links.</li>
                                <li><strong>Consumer Law:</strong> Statutory rights may apply where disclaimers are limited.
                                </li>
                                <li><strong>Allergy or Sensitivity:</strong> You are responsible for inquiring about
                                    materials for allergies.</li>
                            </ul>
                        </div>

                        <div class="mb-4">
                            <h2 class="h4" style="color: #36595c; border-left: 4px solid #6f8d8c; padding-left: 15px;">
                                14. Limitation of Liability</h2>
                            <p style="color: #4d4d4d;">Our liability is limited as follows:</p>
                            <ul style="color: #5f5a5a;">
                                <li><strong>Indirect Damages:</strong> No liability for indirect, special, or punitive
                                    damages.</li>
                                <li><strong>Direct Damages Cap:</strong> Liability is capped at the greater of fees paid or
                                    $100.</li>
                                <li><strong>Release of Liability:</strong> You release Takshila from liability for results
                                    of Service use.</li>
                                <li><strong>Exceptions:</strong> Liability limits apply unless prohibited by law.</li>
                                <li><strong>Timeliness of Claims:</strong> Claims must be filed within one year, where
                                    permitted.</li>
                            </ul>
                        </div>

                        <div class="mb-4">
                            <h2 class="h4" style="color: #36595c; border-left: 4px solid #6f8d8c; padding-left: 15px;">
                                15. Indemnification</h2>
                            <p style="color: #4d4d4d;">You agree to indemnify Takshila against claims arising from:</p>
                            <ul style="color: #5f5a5a;">
                                <li>Your breach of these Terms.</li>
                                <li>Your content infringing third-party rights.</li>
                                <li>Your transactions or interactions with other users.</li>
                                <li>Your unlawful conduct or negligence.</li>
                            </ul>
                            <p style="color: #4d4d4d;">We may control our defense, and you must cooperate.</p>
                        </div>

                        <div class="mb-4">
                            <h2 class="h4" style="color: #36595c; border-left: 4px solid #6f8d8c; padding-left: 15px;">
                                16. Dispute Resolution and Governing Law</h2>
                            <p style="color: #4d4d4d;">Disputes are handled as follows:</p>
                            <ul style="color: #5f5a5a;">
                                <li><strong>Governing Law:</strong> Florida and U.S. federal law govern, excluding conflict
                                    of law principles.</li>
                                <li><strong>Initial Dispute Resolution:</strong> Attempt informal resolution via customer
                                    support.</li>
                                <li><strong>Arbitration Agreement:</strong> Disputes are resolved by binding individual
                                    arbitration, with opt-out within 30 days.</li>
                                <li><strong>Exceptions to Arbitration:</strong> Small claims or IP injunctions may go to
                                    court.</li>
                                <li><strong>Class Action Waiver:</strong> Claims are individual only.</li>
                                <li><strong>Jurisdiction for Legal Proceedings:</strong> Florida courts have jurisdiction if
                                    arbitration does not apply.</li>
                                <li><strong>Jury Trial Waiver:</strong> Court claims waive jury trials.</li>
                                <li><strong>Confidentiality of Arbitration:</strong> Arbitration proceedings are
                                    confidential.</li>
                            </ul>
                        </div>

                        <div class="mb-4">
                            <h2 class="h4" style="color: #36595c; border-left: 4px solid #6f8d8c; padding-left: 15px;">
                                17. Legal and Compliance Clauses</h2>
                            <p style="color: #4d4d4d;">Additional compliance terms include:</p>
                            <ul style="color: #5f5a5a;">
                                <li><strong>Export & Sanctions Compliance:</strong> You represent you are not in a
                                    sanctioned country or on restricted lists and will comply with U.S. export laws.</li>
                                <li><strong>Anti-Money Laundering and Verification:</strong> We may request identity
                                    verification for large or suspicious orders.</li>
                                <li><strong>Law Enforcement Cooperation:</strong> We may report suspected illegal activity
                                    to authorities.</li>
                                <li><strong>Jurisdictional Use Limitations:</strong> You are responsible for local law
                                    compliance.</li>
                                <li><strong>No Third-Party Beneficiaries:</strong> Only you and Takshila may enforce these
                                    Terms.</li>
                                <li><strong>English Version Governs:</strong> The English version of these Terms controls.
                                </li>
                            </ul>
                        </div>

                        <div class="mb-4">
                            <h2 class="h4" style="color: #36595c; border-left: 4px solid #6f8d8c; padding-left: 15px;">
                                18. User Conduct and Account Use</h2>
                            <p style="color: #4d4d4d;">You agree to proper use of the platform:</p>
                            <ul style="color: #5f5a5a;">
                                <li><strong>Prohibited Technical Misuse:</strong> Do not hack, disrupt, or introduce
                                    malicious code.</li>
                                <li><strong>Account Sharing and Protection:</strong> Do not share login credentials; notify
                                    us of unauthorized access.</li>
                                <li><strong>Harassment and Discrimination:</strong> Abusive or discriminatory behavior is
                                    prohibited.</li>
                                <li><strong>User Responsibility for Input Accuracy:</strong> You are responsible for
                                    accurate order and design information.</li>
                                <li><strong>No Endorsement of User Interactions:</strong> Off-platform dealings are not
                                    endorsed by Takshila.</li>
                            </ul>
                        </div>

                        <div class="mb-4">
                            <h2 class="h4"
                                style="color: #36595c; border-left: 4px solid #6f8d8c; padding-left: 15px;">
                                19. User Content and Community Guidelines</h2>
                            <p style="color: #4d4d4d;">Community content rules include:</p>
                            <ul style="color: #5f5a5a;">
                                <li><strong>Views Expressed Disclaimer:</strong> User content reflects user views, not
                                    Takshila’s.</li>
                                <li><strong>No Liability for User Content:</strong> We are not liable for content not yet
                                    removed.</li>
                                <li><strong>No Implied Endorsement or Verification:</strong> User descriptions are not
                                    warranted by Takshila.</li>
                            </ul>
                        </div>

                        <div class="mb-4">
                            <h2 class="h4"
                                style="color: #36595c; border-left: 4px solid #6f8d8c; padding-left: 15px;">
                                20. Product Safety, Quality, and Ethical Practices</h2>
                            <p style="color: #4d4d4d;">Product-related terms include:</p>
                            <ul style="color: #5f5a5a;">
                                <li><strong>Not Intended for Children:</strong> Jewelry is for adults and may pose choking
                                    or allergy risks.</li>
                                <li><strong>Substances in Manufacturing:</strong> Products may contain trace chemicals like
                                    lead or nickel.</li>
                                <li><strong>Conflict-Free and Ethical Sourcing:</strong> We source from conflict-free
                                    suppliers and support fair labor.</li>
                                <li><strong>Quality and Care Disclaimers:</strong> Wear and tear is not a defect; proper
                                    care is your responsibility.</li>
                                <li><strong>Customer’s Post-Delivery Responsibility:</strong> You are responsible for items
                                    after delivery.</li>
                            </ul>
                        </div>

                        <div class="mb-4">
                            <h2 class="h4"
                                style="color: #36595c; border-left: 4px solid #6f8d8c; padding-left: 15px;">
                                21. Additional Disclaimers and Liability Protections</h2>
                            <p style="color: #4d4d4d;">Additional disclaimers include:</p>
                            <ul style="color: #5f5a5a;">
                                <li><strong>No Professional Advice:</strong> Information is not professional advice.</li>
                                <li><strong>User’s Use at Own Risk:</strong> You use Services at your sole risk.</li>
                                <li><strong>Limitation of Remedies:</strong> Remedies are limited to those in these Terms.
                                </li>
                                <li><strong>No Indirect or Punitive Damages:</strong> Excluded to the extent permitted by
                                    law.</li>
                                <li><strong>No Warranty of Unique Outcomes:</strong> AI designs may not be unique.</li>
                                <li><strong>Third-Party Beneficiaries of Disclaimers:</strong> Disclaimers extend to our
                                    partners.</li>
                            </ul>
                        </div>

                        <div class="mb-4">
                            <h2 class="h4"
                                style="color: #36595c; border-left: 4px solid #6f8d8c; padding-left: 15px;">
                                22. Communications and Miscellaneous</h2>
                            <p style="color: #4d4d4d;">Miscellaneous terms include:</p>
                            <ul style="color: #5f5a5a;">
                                <li><strong>Electronic Communications Consent:</strong> You consent to electronic
                                    communications.</li>
                                <li><strong>Opt-Out of Marketing:</strong> Unsubscribe from marketing emails as described in
                                    our Privacy Policy.</li>
                                <li><strong>Updates to Terms and Policies:</strong> Material changes will be notified via
                                    email or site posting.</li>
                                <li><strong>Changes to Services:</strong> We may modify or discontinue Services without
                                    liability.</ assorted <li><strong>No Waiver:</strong> Non-enforcement does not waive our
                                    rights.</li>
                                <li><strong>Severability:</strong> Invalid provisions do not affect remaining Terms.</li>
                                <li><strong>Entire Agreement:</strong> These Terms are the complete agreement.</li>
                                <li><strong>Assignment:</strong> You may not assign rights without consent; we may assign
                                    freely.</li>
                                <li><strong>Force Majeure:</strong> We are not liable for delays beyond our control.</li>
                                <li><strong>Survival:</strong> Certain provisions survive termination.</li>
                            </ul>
                        </div>

                        <div class="mb-4">
                            <h2 class="h4"
                                style="color: #36595c; border-left: 4px solid #6f8d8c; padding-left: 15px;">
                                23. Contact Information</h2>
                            <p style="color: #4d4d4d;">For questions or concerns about these Terms, contact us at:</p>
                            <div
                                style="background: rgba(255, 255, 255, 0.1); border: 1px solid #938d81; border-radius: 10px; padding: 15px;">
                                <p class="mb-1" style="color: #4d4d4d;"><strong>Email:</strong> <span
                                        style="color: #6f8d8c;">aikanshtyagi@takshila.co</span></p>
                                <p class="mb-1" style="color: #4d4d4d;"><strong>Website:</strong> <a
                                        href="https://takshila.co" target="_blank"
                                        style="color: #6f8d8c;">https://takshila.co</a></p>
                                <p class="mb-0" style="color: #4d4d4d;"><strong>Address:</strong> <span
                                        style="color: #6f8d8c;">Takshila Jewelry, 5229 4th St, Zephyrhills, FL 33542,
                                        USA</span></p>
                            </div>
                            <p style="color: #4d4d4d; margin-top: 15px;">We value honesty, transparency, and customer
                                trust. Takshila’s mission is to empower creativity in jewelry design and conduct business
                                fairly, safeguarding both our customers and our company. Thank you for taking the time to
                                read these Terms.</p>
                            <p style="color: #4d4d4d;">Happy designing and shopping on Takshila!</p>
                        </div>

                        <div class="text-center mt-5">
                            <a href="{{ route('home') }}" class="btn me-3"
                                style="background: linear-gradient(135deg, #36595c 0%, #406a6c 100%); border: 1px solid #938d81; color: #fff; padding: 10px 25px; border-radius: 25px; text-decoration: none; transition: all 0.3s ease;">
                                <i class="fa fa-home me-2"></i>Back to Home
                            </a>
                            <a href="{{ route('login') }}" class="btn"
                                style="background: transparent; border: 2px solid #6f8d8c; color: #6f8d8c; padding: 10px 25px; border-radius: 25px; text-decoration: none; transition: all 0.3s ease;">
                                <i class="fa fa-user me-2"></i>Login
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <style>
        .card {
            backdrop-filter: blur(27px);
            -webkit-backdrop-filter: blur(27px);
        }

        .card-header h1 {
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.3);
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
        }

        h2 {
            font-weight: 600;
            margin-bottom: 15px;
        }

        ul {
            padding-left: 20px;
        }

        li {
            margin-bottom: 8px;
            line-height: 1.6;
        }

        p {
            line-height: 1.7;
            margin-bottom: 15px;
        }
    </style>
@endsection
