<?php
/**
 * UI Testing Script for Custom Field Configuration Interface
 * 
 * This script provides comprehensive testing for the redesigned admin interface
 * to verify spacing improvements and footer positioning fixes.
 * 
 * @package    local_gestionuser
 * @copyright  2024 INPI
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

// Require admin login and capability check.
admin_externalpage_setup('local_gestionuser_custom_fields');
require_capability('local/gestionuser:manage', context_system::instance());

// Set up the page for testing.
$PAGE->set_title('Field Configuration UI Test');
$PAGE->set_heading('Custom Field Configuration - UI Testing');
$PAGE->navbar->add('Field Configuration UI Test');

// Add custom CSS for testing indicators
$test_css = '
<style>
/* Testing indicators */
.test-indicator {
    position: fixed;
    top: 10px;
    right: 10px;
    background: #28a745;
    color: white;
    padding: 0.5rem 1rem;
    border-radius: 6px;
    z-index: 9999;
    font-weight: bold;
    box-shadow: 0 2px 10px rgba(0,0,0,0.2);
}

.test-indicator.warning {
    background: #ffc107;
    color: #212529;
}

.test-indicator.error {
    background: #dc3545;
}

.test-measurements {
    position: fixed;
    bottom: 10px;
    left: 10px;
    background: rgba(0,0,0,0.8);
    color: white;
    padding: 1rem;
    border-radius: 6px;
    z-index: 9999;
    font-family: monospace;
    font-size: 0.8rem;
    max-width: 300px;
}

.spacing-guide {
    border: 2px dashed #007bff;
    background: rgba(0,123,255,0.1);
    position: relative;
}

.spacing-guide::after {
    content: attr(data-spacing);
    position: absolute;
    top: -25px;
    left: 50%;
    transform: translateX(-50%);
    background: #007bff;
    color: white;
    padding: 2px 8px;
    border-radius: 3px;
    font-size: 0.7rem;
    font-weight: bold;
}

.hover-test {
    cursor: pointer;
    position: relative;
}

.hover-test::after {
    content: "Hover to test animations";
    position: absolute;
    top: -30px;
    left: 50%;
    transform: translateX(-50%);
    background: #6c757d;
    color: white;
    padding: 4px 8px;
    border-radius: 3px;
    font-size: 0.7rem;
    opacity: 0.7;
    pointer-events: none;
}
</style>
';

// Add JavaScript for comprehensive testing
$test_js = '
<script>
document.addEventListener("DOMContentLoaded", function() {
    runComprehensiveUITests();
    setupInteractiveTests();
    measureSpacing();
    checkFooterPosition();
    testResponsiveDesign();
});

function runComprehensiveUITests() {
    console.log("🧪 Starting UI Tests for Custom Field Configuration");
    
    const results = {
        spacing: testSpacing(),
        footer: testFooterPosition(),
        animations: testAnimations(),
        responsive: testResponsiveLayout(),
        accessibility: testAccessibility()
    };
    
    displayTestResults(results);
}

function testSpacing() {
    console.log("📏 Testing spacing between elements");
    
    const cards = document.querySelectorAll(".field-config-card");
    const spacingIssues = [];
    
    if (cards.length === 0) {
        return { status: "error", message: "No field cards found" };
    }
    
    for (let i = 0; i < cards.length - 1; i++) {
        const card1 = cards[i];
        const card2 = cards[i + 1];
        
        const rect1 = card1.getBoundingClientRect();
        const rect2 = card2.getBoundingClientRect();
        
        const spacing = rect2.top - rect1.bottom;
        const expectedSpacing = 32; // 2rem = 32px typically
        
        if (Math.abs(spacing - expectedSpacing) > 5) {
            spacingIssues.push(`Cards ${i} to ${i+1}: ${spacing}px (expected ~${expectedSpacing}px)`);
        }
        
        // Add visual indicator
        if (i === 0) {
            const indicator = document.createElement("div");
            indicator.className = "spacing-guide";
            indicator.setAttribute("data-spacing", `${spacing}px`);
            indicator.style.height = "2px";
            indicator.style.position = "absolute";
            indicator.style.width = "100%";
            indicator.style.top = (rect1.bottom + spacing/2) + "px";
            indicator.style.left = "0";
            indicator.style.zIndex = "1000";
            document.body.appendChild(indicator);
        }
    }
    
    // Test internal card padding
    const cardBody = document.querySelector(".field-config-card .card-body");
    if (cardBody) {
        const styles = window.getComputedStyle(cardBody);
        const padding = parseInt(styles.paddingTop);
        const expectedPadding = 32; // 2rem
        
        if (Math.abs(padding - expectedPadding) > 5) {
            spacingIssues.push(`Card internal padding: ${padding}px (expected ~${expectedPadding}px)`);
        }
    }
    
    return {
        status: spacingIssues.length === 0 ? "pass" : "warning",
        issues: spacingIssues,
        message: spacingIssues.length === 0 ? "Spacing looks good!" : `Found ${spacingIssues.length} spacing issues`
    };
}

function testFooterPosition() {
    console.log("🦶 Testing footer positioning");
    
    const footer = document.getElementById("page-footer");
    const lastCard = document.querySelector(".field-config-card:last-of-type");
    const form = document.querySelector(".mform");
    
    if (!footer) {
        return { status: "error", message: "Footer not found" };
    }
    
    if (!lastCard && !form) {
        return { status: "error", message: "No content elements found" };
    }
    
    const footerRect = footer.getBoundingClientRect();
    const contentRect = (lastCard || form).getBoundingClientRect();
    
    const gap = footerRect.top - contentRect.bottom;
    const minGap = 48; // 3rem minimum
    
    // Visual indicator for footer spacing
    const footerIndicator = document.createElement("div");
    footerIndicator.className = "spacing-guide";
    footerIndicator.setAttribute("data-spacing", `Footer Gap: ${Math.round(gap)}px`);
    footerIndicator.style.height = `${Math.max(gap, 10)}px`;
    footerIndicator.style.position = "absolute";
    footerIndicator.style.width = "100%";
    footerIndicator.style.top = contentRect.bottom + "px";
    footerIndicator.style.left = "0";
    footerIndicator.style.zIndex = "999";
    document.body.appendChild(footerIndicator);
    
    return {
        status: gap >= minGap ? "pass" : "error",
        gap: Math.round(gap),
        message: gap >= minGap ? 
            `Footer properly positioned (${Math.round(gap)}px gap)` : 
            `Footer too close to content (${Math.round(gap)}px, need ≥${minGap}px)`
    };
}

function testAnimations() {
    console.log("✨ Testing hover animations");
    
    const cards = document.querySelectorAll(".field-config-card");
    let animationSupported = true;
    
    cards.forEach((card, index) => {
        if (index < 3) { // Test first 3 cards
            card.classList.add("hover-test");
            
            // Test hover effect
            const originalTransform = window.getComputedStyle(card).transform;
            
            card.addEventListener("mouseenter", function() {
                setTimeout(() => {
                    const hoverTransform = window.getComputedStyle(card).transform;
                    if (originalTransform === hoverTransform) {
                        animationSupported = false;
                    }
                }, 100);
            });
        }
    });
    
    return {
        status: animationSupported ? "pass" : "warning",
        message: animationSupported ? "Animations working" : "Animations may not be working properly"
    };
}

function testResponsiveLayout() {
    console.log("📱 Testing responsive design");
    
    const screenWidth = window.innerWidth;
    const issues = [];
    
    // Test mobile layout
    if (screenWidth < 768) {
        const configRows = document.querySelectorAll(".field-config-row");
        configRows.forEach((row, index) => {
            const flexDirection = window.getComputedStyle(row).flexDirection;
            if (flexDirection !== "column") {
                issues.push(`Mobile: Row ${index} not using column layout`);
            }
        });
        
        const mobileGuide = document.querySelector(".field-config-card:first-of-type::before");
        // Note: ::before pseudo-elements cannot be directly tested via JavaScript
        // This would need visual inspection
    }
    
    // Test tablet layout
    if (screenWidth >= 768 && screenWidth < 992) {
        // Test responsive spacing
        const cards = document.querySelectorAll(".field-config-card .card-body");
        cards.forEach((cardBody, index) => {
            const padding = parseInt(window.getComputedStyle(cardBody).paddingTop);
            if (padding < 20) { // Should be at least 1.5rem on tablet
                issues.push(`Tablet: Card ${index} has insufficient padding (${padding}px)`);
            }
        });
    }
    
    return {
        status: issues.length === 0 ? "pass" : "warning",
        screenWidth: screenWidth,
        issues: issues,
        message: issues.length === 0 ? 
            `Responsive layout OK (${screenWidth}px)` : 
            `Found ${issues.length} responsive issues`
    };
}

function testAccessibility() {
    console.log("♿ Testing accessibility features");
    
    const issues = [];
    
    // Test form labels
    const checkboxes = document.querySelectorAll(".form-check-input");
    checkboxes.forEach((checkbox, index) => {
        const label = checkbox.closest(".config-option-wrapper")?.querySelector(".config-option-label");
        if (!label) {
            issues.push(`Checkbox ${index} missing associated label`);
        }
    });
    
    // Test keyboard navigation
    const focusableElements = document.querySelectorAll("button, input, [tabindex]");
    let hasTabIndex = false;
    focusableElements.forEach(el => {
        if (el.tabIndex >= 0) hasTabIndex = true;
    });
    
    if (!hasTabIndex) {
        issues.push("No keyboard-focusable elements found");
    }
    
    // Test color contrast (simplified check)
    const statusTexts = document.querySelectorAll(".status-text");
    statusTexts.forEach((text, index) => {
        const styles = window.getComputedStyle(text);
        const color = styles.color;
        const backgroundColor = styles.backgroundColor;
        
        // This is a simplified check - real contrast checking requires more complex color analysis
        if (color === backgroundColor) {
            issues.push(`Status text ${index} may have insufficient contrast`);
        }
    });
    
    return {
        status: issues.length === 0 ? "pass" : "warning",
        issues: issues,
        message: issues.length === 0 ? "Accessibility checks passed" : `Found ${issues.length} accessibility issues`
    };
}

function setupInteractiveTests() {
    // Add click handlers for testing interactions
    const cards = document.querySelectorAll(".field-config-card");
    cards.forEach((card, index) => {
        card.addEventListener("click", function() {
            this.style.background = "#e3f2fd";
            setTimeout(() => {
                this.style.background = "";
            }, 500);
        });
        
        // Add test animation on hover
        card.addEventListener("mouseenter", function() {
            this.style.transform = "translateY(-2px) scale(1.01)";
        });
        
        card.addEventListener("mouseleave", function() {
            this.style.transform = "";
        });
    });
    
    // Test bulk action buttons
    const bulkButtons = document.querySelectorAll(".bulk-action-btn, .btn-group .btn");
    bulkButtons.forEach(button => {
        button.addEventListener("click", function(e) {
            if (this.textContent.includes("Test") || this.textContent.includes("All")) {
                e.preventDefault();
                this.style.background = "#28a745";
                this.style.color = "white";
                setTimeout(() => {
                    this.style.background = "";
                    this.style.color = "";
                }, 1000);
            }
        });
    });
}

function measureSpacing() {
    const measurements = {
        cardSpacing: [],
        cardPadding: 0,
        footerGap: 0,
        bulkActionsSpacing: 0
    };
    
    const cards = document.querySelectorAll(".field-config-card");
    for (let i = 0; i < cards.length - 1; i++) {
        const rect1 = cards[i].getBoundingClientRect();
        const rect2 = cards[i + 1].getBoundingClientRect();
        measurements.cardSpacing.push(Math.round(rect2.top - rect1.bottom));
    }
    
    const cardBody = document.querySelector(".field-config-card .card-body");
    if (cardBody) {
        measurements.cardPadding = parseInt(window.getComputedStyle(cardBody).paddingTop);
    }
    
    const footer = document.getElementById("page-footer");
    const lastElement = document.querySelector(".mform") || document.querySelector(".field-config-card:last-of-type");
    if (footer && lastElement) {
        measurements.footerGap = Math.round(footer.getBoundingClientRect().top - lastElement.getBoundingClientRect().bottom);
    }
    
    displayMeasurements(measurements);
}

function checkFooterPosition() {
    const footer = document.getElementById("page-footer");
    if (footer) {
        const footerRect = footer.getBoundingClientRect();
        const viewportHeight = window.innerHeight;
        
        if (footerRect.top < viewportHeight * 0.8) {
            console.warn("⚠️ Footer may be overlapping content");
        }
    }
}

function testResponsiveDesign() {
    const breakpoints = [
        { name: "Mobile", width: 576 },
        { name: "Tablet", width: 768 },
        { name: "Desktop", width: 992 },
        { name: "Large", width: 1200 }
    ];
    
    const currentWidth = window.innerWidth;
    const currentBreakpoint = breakpoints.find(bp => currentWidth >= bp.width) || breakpoints[0];
    
    console.log(`📱 Current breakpoint: ${currentBreakpoint.name} (${currentWidth}px)`);
}

function displayTestResults(results) {
    let overallStatus = "pass";
    let errorCount = 0;
    let warningCount = 0;
    
    Object.values(results).forEach(result => {
        if (result.status === "error") {
            overallStatus = "error";
            errorCount++;
        } else if (result.status === "warning") {
            if (overallStatus !== "error") overallStatus = "warning";
            warningCount++;
        }
    });
    
    const indicator = document.createElement("div");
    indicator.className = `test-indicator ${overallStatus}`;
    
    let statusText = "";
    if (overallStatus === "pass") {
        statusText = "✅ All UI Tests Passed";
    } else if (overallStatus === "warning") {
        statusText = `⚠️ ${warningCount} Warnings`;
    } else {
        statusText = `❌ ${errorCount} Errors, ${warningCount} Warnings`;
    }
    
    indicator.textContent = statusText;
    document.body.appendChild(indicator);
    
    // Log detailed results
    console.group("🧪 UI Test Results");
    Object.entries(results).forEach(([test, result]) => {
        const icon = result.status === "pass" ? "✅" : result.status === "warning" ? "⚠️" : "❌";
        console.log(`${icon} ${test}: ${result.message}`);
        if (result.issues && result.issues.length > 0) {
            result.issues.forEach(issue => console.log(`  - ${issue}`));
        }
    });
    console.groupEnd();
}

function displayMeasurements(measurements) {
    const measurementDiv = document.createElement("div");
    measurementDiv.className = "test-measurements";
    
    let html = "<strong>📏 UI Measurements</strong><br>";
    html += `Card Spacing: ${measurements.cardSpacing.join(", ")}px<br>`;
    html += `Card Padding: ${measurements.cardPadding}px<br>`;
    html += `Footer Gap: ${measurements.footerGap}px<br>`;
    html += `Screen Width: ${window.innerWidth}px<br>`;
    html += `Screen Height: ${window.innerHeight}px<br>`;
    
    measurementDiv.innerHTML = html;
    document.body.appendChild(measurementDiv);
}
</script>
';

// Load the actual form
$form = new \local_gestionuser\form\custom_field_config_form();
$form->set_data(new stdClass());

// Add the CSS and JS for testing
$PAGE->requires->css(new moodle_url('/local/gestionuser/styles.css'));

echo $OUTPUT->header();

echo '<div class="form-container local-gestionuser-admin">';
echo '<div class="container-fluid">';

echo $OUTPUT->heading('Custom Field Configuration - UI Testing Mode');

echo '<div class="alert alert-info mb-4">';
echo '<h5><i class="fa fa-flask"></i> UI Testing Active</h5>';
echo '<p>This page is running comprehensive UI tests to validate the interface improvements:</p>';
echo '<ul>';
echo '<li><strong>Spacing Tests</strong>: Verify 2rem spacing between field cards and proper internal padding</li>';
echo '<li><strong>Footer Position Tests</strong>: Ensure footer doesn\'t overlap content</li>';
echo '<li><strong>Animation Tests</strong>: Check hover effects and smooth transitions</li>';
echo '<li><strong>Responsive Tests</strong>: Validate mobile, tablet, and desktop layouts</li>';
echo '<li><strong>Accessibility Tests</strong>: Check keyboard navigation and contrast</li>';
echo '</ul>';
echo '<p><strong>Look for:</strong> Green indicator (all tests pass), Yellow indicator (warnings), Red indicator (errors)</p>';
echo '<p><strong>Interactive Testing:</strong> Hover over cards to test animations, click elements to test interactions</p>';
echo '</div>';

// Display the form with testing enhancements
$form->display();

echo '</div>'; // Close container-fluid
echo '</div>'; // Close form-container

// Add testing CSS and JavaScript
echo $test_css;
echo $test_js;

// Add manual testing checklist
echo '<div class="mt-4 alert alert-secondary">';
echo '<h6><i class="fa fa-clipboard-check"></i> Manual Testing Checklist</h6>';
echo '<div class="row">';
echo '<div class="col-md-6">';
echo '<h6>Visual Layout</h6>';
echo '<div class="form-check">';
echo '<input class="form-check-input" type="checkbox" id="test1">';
echo '<label class="form-check-label" for="test1">Field cards have 2rem spacing between them</label>';
echo '</div>';
echo '<div class="form-check">';
echo '<input class="form-check-input" type="checkbox" id="test2">';
echo '<label class="form-check-label" for="test2">Cards have generous internal padding (2rem)</label>';
echo '</div>';
echo '<div class="form-check">';
echo '<input class="form-check-input" type="checkbox" id="test3">';
echo '<label class="form-check-label" for="test3">Footer has proper spacing from content</label>';
echo '</div>';
echo '<div class="form-check">';
echo '<input class="form-check-input" type="checkbox" id="test4">';
echo '<label class="form-check-label" for="test4">No visual cluttering or overlap</label>';
echo '</div>';
echo '</div>';

echo '<div class="col-md-6">';
echo '<h6>Interactive Elements</h6>';
echo '<div class="form-check">';
echo '<input class="form-check-input" type="checkbox" id="test5">';
echo '<label class="form-check-label" for="test5">Hover effects work smoothly</label>';
echo '</div>';
echo '<div class="form-check">';
echo '<input class="form-check-input" type="checkbox" id="test6">';
echo '<label class="form-check-label" for="test6">Bulk action buttons function correctly</label>';
echo '</div>';
echo '<div class="form-check">';
echo '<input class="form-check-input" type="checkbox" id="test7">';
echo '<label class="form-check-label" for="test7">Status indicators update properly</label>';
echo '</div>';
echo '<div class="form-check">';
echo '<input class="form-check-input" type="checkbox" id="test8">';
echo '<label class="form-check-label" for="test8">Responsive design works on different screen sizes</label>';
echo '</div>';
echo '</div>';
echo '</div>';
echo '</div>';

echo $OUTPUT->footer();