{{-- Reference only: how JewelryCalculationService builds price --}}
<style>
    .calc-flow .flow-box {
        border: 1px solid #d9dee3;
        border-radius: 6px;
        background: #fff;
        padding: 10px 12px;
        height: 100%;
    }
    .calc-flow .flow-box h6 {
        font-size: 0.8rem;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        margin-bottom: 6px;
        color: #566a7f;
    }
    .calc-flow .flow-box code,
    .calc-flow .flow-box .mono {
        font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
        font-size: 0.78rem;
    }
    .calc-flow .flow-arrow {
        text-align: center;
        color: #8592a3;
        font-weight: 600;
        padding: 4px 0;
        font-size: 0.85rem;
    }
    .calc-flow .flow-chip {
        display: inline-block;
        border-radius: 999px;
        padding: 2px 8px;
        font-size: 0.72rem;
        background: #f0f2f5;
        color: #566a7f;
        margin: 0 2px 4px 0;
    }
    .calc-flow .flow-chip.warn {
        background: #fff2e8;
        color: #c25a00;
    }
    .calc-flow .flow-chip.ok {
        background: #e8f5ef;
        color: #1f7a4c;
    }
    .calc-flow .formula {
        background: #f8f9fa;
        border-left: 3px solid #696cff;
        padding: 8px 10px;
        margin: 0;
        font-size: 0.8rem;
        line-height: 1.45;
    }
    .calc-flow .metal-gold { border-top: 3px solid #c09435; }
    .calc-flow .metal-platinum { border-top: 3px solid #6e7b8b; }
    .calc-flow .metal-silver { border-top: 3px solid #8d8b8b; }
    .calc-flow .stone-diamond { border-top: 3px solid #5a8dee; }
    .calc-flow .stone-moissanite { border-top: 3px solid #7b61ff; }
</style>

<div class="card mb-3 calc-flow">
    <div class="card-header py-2 d-flex justify-content-between align-items-center">
        <span>How calculation works <span class="text-muted fw-normal">(reference)</span></span>
        <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#calc-flow-body" aria-expanded="true">
            Toggle
        </button>
    </div>
    <div id="calc-flow-body" class="collapse show">
        <div class="card-body py-3">
            <p class="text-muted small mb-3">
                Same logic as design studio / API / admin calculator.
                Inputs: metal, stone, weight (or ring size), carats, quality (diamond only).
            </p>

            {{-- Step 1 --}}
            <div class="flow-box mb-2">
                <h6>1 · Resolve piece weight</h6>
                <p class="mb-1 small">
                    Ring → look up <strong>ring size → weight (g)</strong> table.
                    Other category → use entered product weight.
                </p>
                <pre class="formula mb-0">effectiveWeight = ringSizeWeight  OR  productWeight</pre>
            </div>
            <div class="flow-arrow">↓</div>

            {{-- Step 2 metals --}}
            <h6 class="text-muted text-uppercase small mb-2">2 · Metal branch</h6>
            <div class="row g-2 mb-2">
                <div class="col-lg-4">
                    <div class="flow-box metal-gold">
                        <h6>Gold</h6>
                        <span class="flow-chip">needs karat + color</span>
                        <span class="flow-chip">uses purity %</span>
                        <pre class="formula mt-2 mb-0">goldWeight = weight × purity%
metalCost  = goldWeight × metal rate
workCost   = weight × working charges
rhodium    = fixed (gold)</pre>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="flow-box metal-platinum">
                        <h6>Platinum</h6>
                        <span class="flow-chip ok">diamond only</span>
                        <span class="flow-chip warn">moissanite blocked</span>
                        <span class="flow-chip">no purity / karat</span>
                        <pre class="formula mt-2 mb-0">metalCost  = weight × metalPlatinum
workCost   = weight × workingChargesPlatinum
rhodium    = fixed (same as gold)</pre>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="flow-box metal-silver">
                        <h6>Silver</h6>
                        <span class="flow-chip">no purity / karat</span>
                        <pre class="formula mt-2 mb-0">metalCost  = weight × metalSilver
workCost   = weight × workingChargesSilver
rhodium    = fixed (silver)</pre>
                    </div>
                </div>
            </div>
            <div class="flow-arrow">↓</div>

            {{-- Step 3 stones --}}
            <h6 class="text-muted text-uppercase small mb-2">3 · Stone branch</h6>
            <div class="row g-2 mb-2">
                <div class="col-md-6">
                    <div class="flow-box stone-diamond">
                        <h6>Diamond</h6>
                        <span class="flow-chip">gold / platinum / silver</span>
                        <pre class="formula mt-2 mb-0">stoneCost = carats × quality rate
setting   = diamondSetting (fixed)
cert      = certification (fixed)
shipment  = shipmentInsurance (fixed)</pre>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="flow-box stone-moissanite">
                        <h6>Moissanite</h6>
                        <span class="flow-chip">gold / silver</span>
                        <span class="flow-chip warn">not with platinum</span>
                        <pre class="formula mt-2 mb-0">stoneCost = carats × moissanite rate
setting   = stoneSettingMoissanite
cert      = certificationMoissanite
shipment  = shipmentSilverMoissanite</pre>
                    </div>
                </div>
            </div>
            <div class="flow-arrow">↓</div>

            {{-- Step 4 totals --}}
            <div class="flow-box mb-2">
                <h6>4 · Piece cost (marked up)</h6>
                <pre class="formula mb-0">baseSubtotal = stoneCost + metalCost + rhodium + workCost + setting

markupAmount = baseSubtotal × platform markup %
commission   = baseSubtotal × designer commission %
baseTotal    = baseSubtotal + markupAmount</pre>
            </div>
            <div class="flow-arrow">↓</div>

            <div class="flow-box mb-3">
                <h6>5 · Customer price</h6>
                <pre class="formula mb-0">totalPrice    = baseTotal + certification + shipment + commission
customerPrice = totalPrice + royalties</pre>
                <p class="text-muted small mb-0 mt-2">
                    Markup &amp; commission apply only to piece cost (stone + metal + rhodium + working charges + setting).
                    Cert, shipment, and royalties are added after — not marked up.
                </p>
            </div>

            {{-- Mermaid-style ASCII overview --}}
            <div class="flow-box">
                <h6>Full path (ASCII)</h6>
                <pre class="formula mb-0" style="white-space: pre; overflow-x: auto;">inputs
  │
  ├─ weight ──────────────┐
  ├─ metalType ──┬─ gold ─┼─► metalCost, workCost, rhodium (gold path)
  │              ├─ platinum ► metalCost, workCost, rhodium (gold rhodium)
  │              │             + force diamond
  │              └─ silver ──► metalCost, workCost, rhodium (silver path)
  │
  └─ stoneType ──┬─ diamond ───► stone, setting, cert, shipment (diamond rates)
                 └─ moissanite ► stone, setting, cert, shipment (moissanite rates)
                                   ✕ blocked if platinum

baseSubtotal = stone + metal + rhodium + work + setting
totalPrice   = baseSubtotal×(1+markup%) + cert + shipment + commission
customer     = totalPrice + royalties</pre>
            </div>

            <p class="text-muted small mb-0 mt-3">
                Example platinum size 7 (8g), 1ct good:
                metal 8×60=480 · working 8×40=320 · stone 1×quality · rhodium/setting/cert/shipment from diamond rates · then markup + commission.
            </p>
        </div>
    </div>
</div>
