<?php
/**
 * Collapsible Bund Tool markup (matches THE_FINAL.html structure).
 * CSS and JS are not inline here: they are enqueued by the shortcode when this template
 * is included, so the same styles (bund-tool.css) and behaviour (bund-tool.js) as
 * THE_FINAL.html are loaded via wp_enqueue_style / wp_enqueue_script in the page footer.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$bund_icon_url = isset( $bund_icon_url ) ? $bund_icon_url : ( CHATOYER_BUND_TOOL_PLUGIN_URL . 'assets/images/bund_icon.png' );
?>
<div class="chatoyer-bund-tool container">
  <div class="card">
    <div class="header">
      <div class="header-title" style = "font-size : 30px">Customize your own Collapsible Bund</div>
      <p style = "text-align : center">Manufactured to your required specifications in Chatoyer's Australian factory.</p>
    </div>
    <?php if ( $bund_icon_url ) : ?>
    <img class="bund-icon" src="<?php echo esc_url( $bund_icon_url ); ?>" alt="Collapsible bund icon" />
    <?php endif; ?>

    <div class="body">
      <div id="asToggle" class="toggle optional" role="button" tabindex="0" aria-expanded="false">
        <div ><strong style = 'font-size: 16px;'>Need help calculating compliant bund capacity?</strong></div>
        <div aria-hidden="true" id="asChev">▾</div>
      </div>
      <div id="asPanel" class="panel tool-panel">
        <div class="section-title" style="border-top:none;border-radius:12px 12px 0 0;">AS1940 requirement</div>
        <div class="body" style="padding-top:10px">
          <div class="fine" style="font-size:13px;color:#334155">
            AS1940 requires secondary containment sized to the <strong>greater of</strong>: <strong>110%</strong> of the largest liquid volume to be stored <strong>OR</strong> <strong>25%</strong> of the total liquid volume to be stored.
            <div style="margin-top:6px">Enter the liquid volume (in litres) and quantity for each container type you have (e.g. drums, IBCs, totes, tanks).</div>
          </div>
          <div class="section-title" style="margin-top:12px;border-radius:12px 12px 0 0;">1) Enter stored volumes</div>
          <div class="body" style="padding-top:10px">
            <div class="table-wrap">
              <table>
                <thead>
                  <tr>
                    <th style="width:45%">Liquid volume to be stored (L)</th>
                    <th style="width:25%">Quantity</th>
                    <th style="width:30%"></th>
                  </tr>
                </thead>
                <tbody id="asTbody"></tbody>
              </table>
            </div>
            <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:10px">
              <button class="btn secondary small" id="asAdd" type="button">Add another stored volume</button>
              <button class="btn secondary small" id="asClear" type="button">Clear</button>
            </div>
            <div id="asValidation" class="err">Please enter a valid liquid volume and quantity in the first row.</div>
            <div class="section-title" style="margin-top:14px;border-radius:12px 12px 0 0;">2) AS1940 minimum containment capacity</div>
            <div class="body" style="padding-top:10px">
              <div id="asResults" class="result" style="display:none"></div>
              <div class="fine" style="margin-top:10px">Tip: If your storage is outdoors, you may need to allow for rainfall and freeboard depending on site conditions and regulations.</div>
            </div>
          </div>
        </div>
      </div>

      <div style="margin-top:12px;max-width:860px;margin-left:auto;margin-right:auto">
        <div id="matToggle" class="toggle optional" role="button" tabindex="0" aria-expanded="false">
          <div><strong style = 'font-size: 16px;'>Need help selecting a material?</strong></div>
          <div aria-hidden="true" id="matChev">▾</div>
        </div>
        <div id="matPanel" class="panel tool-panel">
          <div class="grid" style="margin-top:10px">
            <div>
              <label for="chemical">Select chemical</label>
              <select id="chemical">
                <option value="">-- Choose a chemical --</option>
                <option value="__CONSULT__">Chemical not found (not listed)</option>
              </select>
              <div class="hint">Ratings are based on Chatoyer's chemical resistance charts. If unsure, request advice in the notes.</div>
            </div>
            <div>
              <label>Recommendation</label>
              <div class="result" id="chemResult" style="margin-top:0"></div>
            </div>
          </div>
          <div style="margin-top:12px">
            <label for="matAttachments">Attach SDS (optional)</label>
            <input id="matAttachments" type="file" multiple />
            <div class="fine" style="font-style:normal">Attach the SDS (one or more) for the chemicals you intend to store so Chatoyer can confirm compatibility.</div>
          </div>
          <div class="fine" style="margin-top:10px">PVC (900gsm, Yellow, 5 year UV resistance) | PVC (1370gsm, Black, 5 year UV resistance) | XR‑5 (1020gsm, Black, 10 year UV resistance)</div>
        </div>
      </div>

      <div id="toolsSpacer" style="height:14px"></div>
      <div class="section-title">Bund configurator</div>
      <div class="body">
        <div class="grid">
          <div>
            <label for="length">Internal length (m)</label>
            <input type="number" id="length" min="1" max="20" step="0.1" placeholder="e.g. 3.5" />
            <div class="hint">Minimum 1.0 m. Maximum 20.0 m.</div>
          </div>
          <div>
            <label for="width">Internal width (m)</label>
            <input type="number" id="width" min="1" max="20" step="0.1" placeholder="e.g. 2.0" />
            <div class="hint">Minimum 1.0 m. Maximum 20.0 m.</div>
          </div>
          <div>
            <label for="height">Wall height (mm)</label>
            <select id="height">
              <option value="">Select height</option>
              <option value="300">300 mm</option>
              <option value="500">500 mm</option>
            </select>
          </div>
        </div>
        <div class="grid" style="margin-top:12px">
          <div>
            <label for="material">Material</label>
            <select id="material">
              <option value="">Select material</option>
              <option value="PVC 900 GSM (Yellow)">PVC 900 GSM (Yellow)</option>
              <option value="PVC 1370 GSM (Black)">PVC 1370 GSM (Black)</option>
              <option value="XR-5 1020 GSM (Black)">XR-5 1020 GSM (Black)</option>
            </select>
          </div>
          <div>
            <label for="qty">Quantity</label>
            <input type="number" id="qty" min="1" step="1" value="1" />
            <div class="hint">Minimum 1.</div>
          </div>
        </div>
        <div id="calc" class="result" style="display:none">
          <table style="width:100%;border-collapse:collapse">
            <tbody>
              <tr>
                <td style="padding:6px 0;vertical-align:top"><strong>Containment capacity</strong></td>
                <td style="padding:6px 0;vertical-align:top"><span id="capOut" style="font-size:20px;font-weight:900"></span></td>
                <td style="padding:6px 0;vertical-align:top"><span class="pill">internal dimensions</span></td>
              </tr>
              <tr>
                <td style="padding:6px 0;vertical-align:top"><strong>Estimated footprint</strong></td>
                <td style="padding:6px 0;vertical-align:top"><span id="fpOut"></span></td>
                <td style="padding:6px 0;vertical-align:top"><span class="pill" id="fpPill">+0.7 m each direction</span></td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
      <div style="margin-top:12px">
        <button class="btn secondary" id="addConfig" type="button">Add to quote</button>
        <div class="hint">Add this size to the table. You can include multiple configurations in one quote request.</div>
      </div>
      <div style="margin-top:14px">
        <label>Your bund dimensions</label>
        <div class="table-wrap cfg-table">
          <table>
            <thead>
              <tr>
                <th>#</th>
                <th>Internal (L × W × H)</th>
                <th>Material</th>
                <th>Capacity</th>
                <th>Footprint</th>
                <th>Qty</th>
                <th>Accessories</th>
              </tr>
            </thead>
            <tbody id="cfgTbody">
              <tr><td colspan="7" class="fine">No configurations added yet.</td></tr>
            </tbody>
          </table>
        </div>
      </div>
      <div id="cfgErr" class="err">Please add at least one configuration before requesting a quote.</div>
      <div style="margin-top:14px">
        <button class="btn" id="rfqToggleBtn" type="button">Proceed to additional details</button>
        <div class="rfq-panel" id="rfqPanel">
          <div class="grid" style="margin-top:10px">
            <div>
              <label for="firstName">First name</label>
              <input id="firstName" type="text" placeholder="e.g. John" />
            </div>
            <div>
              <label for="lastName">Last name</label>
              <input id="lastName" type="text" placeholder="e.g. Smith" />
            </div>
            <div>
              <label for="company">Company name</label>
              <input id="company" type="text" placeholder="e.g. ACME Pty Ltd" />
            </div>
            <div>
              <label for="email">Email address</label>
              <input id="email" type="email" placeholder="e.g. john@company.com" />
            </div>
            <div>
              <label for="phone">Phone number</label>
              <input id="phone" type="tel" placeholder="e.g. 0412 345 678" />
            </div>
            <div>
              <label for="deliveryLocation">Delivery suburb / postcode</label>
              <input id="deliveryLocation" type="text" placeholder="e.g. Yatala 4207" />
            </div>
            <div>
              <label for="state">State / Region</label>
              <select id="state">
                <option value="">Select state</option>
                <option>ACT</option>
                <option>NSW</option>
                <option>NT</option>
                <option>QLD</option>
                <option>SA</option>
                <option>TAS</option>
                <option>VIC</option>
                <option>WA</option>
                <option>New Zealand</option>
                <option>Export</option>
              </select>
            </div>
            <div>
              <label for="projectDate">Required project date (optional)</label>
              <input id="projectDate" type="date" />
              <div id="urgentNotice" class="result" style="display:none;margin-top:10px">Requesting this product within this timeframe is classified as an urgent request by Chatoyer.</div>
            </div>
          </div>
          <div style="margin-top:10px">
            <label for="attachments">Attach documents (optional)</label>
            <input id="attachments" type="file" multiple />
          </div>
          <div style="margin-top:10px">
            <label for="notes">Additional notes (optional)</label>
            <textarea id="notes" rows="4"></textarea>
          </div>
          <div id="rfqErr" class="err">Please complete all required contact and delivery details.</div>
          <button class="btn" id="sendRfq" type="button" style="margin-top:12px">Send Quote Request</button>
          <div id="rfqSuccess" class="result" style="display:none;margin-top:12px">Quote request captured. A Chatoyer team member will respond using the contact details provided.</div>
        </div>
      </div>
    </div>
  </div>
</div>
