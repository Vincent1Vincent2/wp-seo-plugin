/**
 * WP SEO Analyzer - Enhanced JavaScript with ACF Support
 * Handles real-time analysis, UI interactions, and AJAX communications
 * Enhanced to include ACF field processing while maintaining original styling
 */

(function ($) {
  "use strict";

  // Global configuration
  const WP_SEO = {
    postId: null,
    nonce: null,
    analysisTimer: null,
    isAnalyzing: false,
    lastContent: "",
    debounceDelay: 3000,
    userInteracting: false,
    interactionTimer: null,
    acfActive: false, // New: Track ACF integration status
    cache: {
      analysis: null,
      timestamp: null,
      ttl: 300000, // 5 minutes
    },
  };

  /**
   * Initialize the SEO analyzer
   */
  function init() {
    // Get post ID and nonce from hidden fields
    WP_SEO.postId = $("#wp-seo-post-id").val();
    WP_SEO.nonce = $("#wp-seo-nonce").val();

    // Check if ACF integration is active
    WP_SEO.acfActive =
      typeof wp_seo_ajax !== "undefined" && wp_seo_ajax.acf_active;

    if (!WP_SEO.postId || !WP_SEO.nonce) {
      console.warn("WP SEO: Missing post ID or nonce");
      return;
    }

    // Bind events
    bindEvents();

    // Initialize UI components
    initializeUI();

    // Set up real-time analysis for content editors
    setupRealtimeAnalysis();

    // Load initial analysis if available
    loadInitialAnalysis();

    console.log(
      "WP SEO Analyzer initialized" +
        (WP_SEO.acfActive ? " with ACF support" : "")
    );
  }

  /**
   * Bind event handlers
   */
  function bindEvents() {
    // Refresh button
    $(document).on("click", "#wp-seo-refresh", function (e) {
      e.preventDefault();
      refreshAnalysis();
    });

    // Insights button
    $(document).on("click", "#wp-seo-insights", function (e) {
      e.preventDefault();
      showInsights();
    });

    // Individual check refresh
    $(document).on("click", ".refresh-check", function (e) {
      e.preventDefault();
      const checkType = $(this).data("check");
      refreshIndividualCheck(checkType);
    });

    // Category toggle
    $(document).on("click", ".category-header", function () {
      toggleCategory($(this));
    });

    // Check details toggle
    $(document).on("click", ".check-header", function () {
      toggleCheckDetails($(this));
    });

    // Recommendation tabs - Fixed to prevent page reload
    $(document).on("click", ".rec-tab", function (e) {
      e.preventDefault();
      e.stopPropagation();
      switchRecommendationTab($(this));
    });

    // Track user interaction with editors and ACF fields
    $(document).on(
      "focus",
      '#content, .wp-editor-area, [id*="acf-"], input[name*="acf"], textarea[name*="acf"]',
      function () {
        WP_SEO.userInteracting = true;
        clearTimeout(WP_SEO.interactionTimer);
      }
    );

    $(document).on(
      "blur",
      '#content, .wp-editor-area, [id*="acf-"], input[name*="acf"], textarea[name*="acf"]',
      function () {
        WP_SEO.interactionTimer = setTimeout(function () {
          WP_SEO.userInteracting = false;
        }, 2000);
      }
    );

    // Keyboard shortcuts
    $(document).on("keydown", function (e) {
      // Ctrl/Cmd + Shift + S to refresh analysis
      if ((e.ctrlKey || e.metaKey) && e.shiftKey && e.key === "S") {
        e.preventDefault();
        refreshAnalysis();
      }
    });
  }

  /**
   * Initialize UI components
   */
  function initializeUI() {
    // Add tooltips
    addTooltips();

    // Initialize progress bars
    initializeProgressBars();

    // Set up collapsible sections
    setupCollapsibleSections();

    // Add keyboard navigation
    setupKeyboardNavigation();

    // Show ACF integration status if active
    if (WP_SEO.acfActive) {
      showACFIntegrationStatus();
    }
  }

  /**
   * Show ACF integration status indicator
   */
  function showACFIntegrationStatus() {
    if (!$(".acf-integration-indicator").length) {
      const indicator =
        '<div class="acf-integration-indicator" title="ACF Integration Active - Field content included in analysis">🔗 ACF</div>';
      $(".wp-seo-header").append(indicator);
    }
  }

  /**
   * Set up real-time analysis for content changes
   */
  function setupRealtimeAnalysis() {
    // TinyMCE editor
    if (typeof tinymce !== "undefined") {
      tinymce.on("AddEditor", function (e) {
        const editor = e.editor;
        if (editor.id === "content") {
          editor.on("input keyup", function () {
            scheduleRealtimeAnalysis();
          });
        }
      });
    }

    // Gutenberg editor
    if (wp && wp.data) {
      let lastContent = "";
      wp.data.subscribe(function () {
        const currentContent = wp.data
          .select("core/editor")
          .getEditedPostContent();
        if (currentContent !== lastContent) {
          lastContent = currentContent;
          scheduleRealtimeAnalysis();
        }
      });
    }

    // Classic editor fallback
    $("#content").on("input keyup", function () {
      scheduleRealtimeAnalysis();
    });

    // ACF fields - Enhanced monitoring for all ACF field types
    if (WP_SEO.acfActive) {
      // Text and textarea ACF fields
      $(document).on(
        "input keyup change",
        '[id*="acf-"], input[name*="acf"], textarea[name*="acf"]',
        function () {
          scheduleRealtimeAnalysis();
        }
      );

      // WYSIWYG ACF fields (TinyMCE instances)
      if (typeof tinymce !== "undefined") {
        tinymce.on("AddEditor", function (e) {
          const editor = e.editor;
          if (editor.id.indexOf("acf-") !== -1) {
            editor.on("input keyup", function () {
              scheduleRealtimeAnalysis();
            });
          }
        });
      }

      // ACF Image and gallery fields
      $(document).on(
        "change",
        'input[type="hidden"][name*="acf"]',
        function () {
          scheduleRealtimeAnalysis();
        }
      );

      // ACF Repeater and flexible content add/remove actions
      $(document).on(
        "click",
        ".acf-repeater .acf-row-handle, .acf-flexible-content .acf-fc-layout-handle",
        function () {
          setTimeout(scheduleRealtimeAnalysis, 1000); // Delay to allow DOM updates
        }
      );
    }
  }

  /**
   * Schedule real-time analysis with debouncing
   */
  function scheduleRealtimeAnalysis() {
    // Don't analyze if user is actively typing
    if (WP_SEO.userInteracting) {
      return;
    }

    // Clear existing timer
    clearTimeout(WP_SEO.analysisTimer);

    // Set new timer
    WP_SEO.analysisTimer = setTimeout(function () {
      performRealtimeAnalysis();
    }, WP_SEO.debounceDelay);
  }

  /**
   * Perform real-time analysis (enhanced with ACF processing)
   */
  function performRealtimeAnalysis() {
    if (WP_SEO.isAnalyzing) {
      return;
    }

    // Get current content
    let content = getCurrentContent();

    // Check if content has changed
    if (content === WP_SEO.lastContent) {
      return;
    }

    WP_SEO.lastContent = content;

    // Show subtle loading indicator
    showSubtleLoading();

    // Update loading message for ACF
    if (WP_SEO.acfActive) {
      $(".loading-content p").text("Analyzing content and ACF fields...");
    }

    // Perform analysis
    $.ajax({
      url: ajaxurl,
      type: "POST",
      data: {
        action: "wp_seo_analyze_post",
        post_id: WP_SEO.postId,
        content: content,
        nonce: WP_SEO.nonce,
      },
      success: function (response) {
        if (response.success) {
          updateRealtimeResults(response.data);
          updateCache(response.data);

          // Log ACF processing if available
          if (WP_SEO.acfActive && response.data.acf_details) {
            console.log(
              "ACF fields processed:",
              response.data.acf_details.fields_processed
            );
          }
        } else {
          console.warn(
            "WP SEO: Real-time analysis failed:",
            response.data.message
          );
        }
      },
      error: function (xhr, status, error) {
        console.error("WP SEO: AJAX error during real-time analysis:", error);
      },
      complete: function () {
        hideSubtleLoading();
      },
    });
  }

  /**
   * Get current content from active editor
   */
  function getCurrentContent() {
    let content = "";

    // Try Gutenberg first
    if (wp && wp.data && wp.data.select("core/editor")) {
      try {
        content = wp.data.select("core/editor").getEditedPostContent();
        if (content) return content;
      } catch (e) {
        // Gutenberg not available
      }
    }

    // Try TinyMCE
    if (typeof tinymce !== "undefined") {
      const editor = tinymce.get("content");
      if (editor && !editor.isHidden()) {
        content = editor.getContent();
        if (content) return content;
      }
    }

    // Fallback to textarea
    const textarea = $("#content");
    if (textarea.length) {
      content = textarea.val();
    }

    return content || "";
  }

  /**
   * Update real-time results in the interface
   */
  function updateRealtimeResults(analysis) {
    // Update score
    updateScoreDisplay(analysis);

    // Update metrics
    updateMetricsDisplay(analysis);

    // Update checks
    updateChecksDisplay(analysis);

    // Update recommendations
    updateRecommendationsDisplay(analysis);

    // Show ACF contribution info if available
    if (
      WP_SEO.acfActive &&
      analysis.acf_details &&
      analysis.acf_details.fields_processed > 0
    ) {
      updateACFContributionDisplay(analysis.acf_details);
    }

    // Add visual feedback for changes
    $(".wp-seo-wrapper").addClass("updated");
    setTimeout(function () {
      $(".wp-seo-wrapper").removeClass("updated");
    }, 500);
  }

  /**
   * Update ACF contribution display
   */
  function updateACFContributionDisplay(acfDetails) {
    let $acfInfo = $(".acf-contribution-info");

    if (!$acfInfo.length) {
      $acfInfo = $('<div class="acf-contribution-info"></div>');
      $(".wp-seo-metrics-dashboard").after($acfInfo);
    }

    const fieldsProcessed = acfDetails.fields_processed || 0;
    const contentSources = acfDetails.content_sources
      ? acfDetails.content_sources.length
      : 0;

    $acfInfo.html(`
      <h4><span class="dashicons dashicons-admin-links"></span> ACF Integration</h4>
      <p><strong>${fieldsProcessed}</strong> ACF fields processed from <strong>${contentSources}</strong> content sources</p>
    `);
  }

  /**
   * Update score display
   */
  function updateScoreDisplay(analysis) {
    const percentage = analysis.percentage || 0;
    const grade = analysis.grade || "F";
    const statusClass = analysis.status_class || "score-poor";

    // Update score circle
    $(".score-number").text(percentage + "%");
    $(".score-grade").text(grade);
    $(".score-circle")
      .removeClass("score-excellent score-good score-warning score-poor")
      .addClass(statusClass);

    // Update description
    let description = "";
    if (percentage >= 80) {
      description = "Excellent! Your content is wewp-optimized for SEO.";
    } else if (percentage >= 60) {
      description = "Good work! Some improvements can boost your SEO.";
    } else if (percentage >= 40) {
      description = "Getting there! Several areas need attention.";
    } else {
      description = "Needs work! Focus on the critical issues below.";
    }
    $(".score-description").text(description);

    // Animate score change
    animateScoreChange(percentage);
  }

  /**
   * Update metrics display
   */
  function updateMetricsDisplay(analysis) {
    if (
      !analysis.content_analysis ||
      !analysis.content_analysis.content_metrics
    ) {
      return;
    }

    const metrics = analysis.content_analysis.content_metrics;
    const contentAnalysis = analysis.content_analysis;

    // Update individual metrics
    $(".metric-item").each(function () {
      const $item = $(this);
      const label = $item.find(".metric-label").text().toLowerCase();

      let value = "";
      switch (label) {
        case "word count":
          value = contentAnalysis.word_count || 0;
          break;
        case "reading time":
          value = Math.round(metrics.reading_time_minutes || 0) + "m";
          break;
        case "headings":
          value = (contentAnalysis.heading_structure || []).length;
          break;
        case "images":
          value = (contentAnalysis.images || []).length;
          break;
        case "links":
          value = (contentAnalysis.links || []).length;
          break;
        case "avg sentence":
          value = Math.round(metrics.avg_words_per_sentence || 0) + "w";
          break;
      }

      if (value !== "") {
        $item.find(".metric-value").text(value);

        // Add update animation
        $item.addClass("metric-updated");
        setTimeout(function () {
          $item.removeClass("metric-updated");
        }, 300);
      }
    });
  }

  /**
   * Update checks display
   */
  function updateChecksDisplay(analysis) {
    if (!analysis.checks) {
      return;
    }

    Object.keys(analysis.checks).forEach(function (checkName) {
      const check = analysis.checks[checkName];
      const $checkItem = $('.seo-check-item[data-check="' + checkName + '"]');

      if ($checkItem.length) {
        updateCheckItem($checkItem, check);
      }
    });
  }

  /**
   * Update individual check item
   */
  function updateCheckItem($checkItem, check) {
    // Update status class
    $checkItem
      .removeClass("check-pass check-warning check-fail")
      .addClass("check-" + (check.status || "unknown"));

    // Update message
    $checkItem.find(".check-message").text(check.message || "");

    // Update score
    const score = check.score || 0;
    const maxScore = check.max_score || 0;
    const percentage = maxScore > 0 ? Math.round((score / maxScore) * 100) : 0;

    $checkItem.find(".score-text").text(score + "/" + maxScore);
    $checkItem.find(".score-fill").css("width", percentage + "%");

    // Update details if expanded
    const $details = $checkItem.find(".check-details");
    if ($details.is(":visible")) {
      updateCheckDetails($details, check);
    }

    // Add update animation
    $checkItem.addClass("check-updated");
    setTimeout(function () {
      $checkItem.removeClass("check-updated");
    }, 300);
  }

  /**
   * Update check details
   */
  function updateCheckDetails($details, check) {
    $details.empty();

    // Add details section
    if (check.details && check.details.length > 0) {
      const $detailSection = $(
        '<div class="detail-section"><h5>Details:</h5><ul></ul></div>'
      );
      const $detailList = $detailSection.find("ul");

      check.details.forEach(function (detail) {
        $detailList.append("<li>" + escapeHtml(detail) + "</li>");
      });

      $details.append($detailSection);
    }

    // Add improvements section
    if (check.improvements && check.improvements.length > 0) {
      const $improvementSection = $(
        '<div class="improvement-section"><h5>Specific Improvements:</h5><ul class="improvement-list"></ul></div>'
      );
      const $improvementList = $improvementSection.find("ul");

      check.improvements.forEach(function (improvement) {
        $improvementList.append("<li>" + escapeHtml(improvement) + "</li>");
      });

      $details.append($improvementSection);
    }

    // Add metrics section
    if (check.metrics && Object.keys(check.metrics).length > 0) {
      const $metricsSection = $(
        '<div class="metrics-section"><h5>Current Metrics:</h5><div class="metrics-display"></div></div>'
      );
      const $metricsDisplay = $metricsSection.find(".metrics-display");

      Object.keys(check.metrics).forEach(function (key) {
        const value = check.metrics[key];
        const label = key
          .replace(/_/g, " ")
          .replace(/\b\w/g, (l) => l.toUpperCase());

        $metricsDisplay.append(
          '<div class="metric-display-item">' +
            '<span class="metric-label">' +
            escapeHtml(label) +
            ":</span>" +
            '<span class="metric-value">' +
            escapeHtml(value) +
            "</span>" +
            "</div>"
        );
      });

      $details.append($metricsSection);
    }
  }

  /**
   * Update recommendations display
   */
  function updateRecommendationsDisplay(analysis) {
    if (!analysis.recommendations) {
      return;
    }

    const recommendations = analysis.recommendations;

    // Update priority actions
    updateRecommendationPanel(
      "priority",
      recommendations.immediate_actions || []
    );

    // Update quick wins (from content improvements with high scores)
    const quickWins = (recommendations.content_improvements || []).filter(
      function (item) {
        return item.priority !== "high";
      }
    );
    updateRecommendationPanel("quick", quickWins);

    // Update content improvements
    updateRecommendationPanel(
      "content",
      recommendations.content_improvements || []
    );

    // Update ACF recommendations if available
    if (WP_SEO.acfActive && recommendations.acf_recommendations) {
      updateACFRecommendationsPanel(recommendations.acf_recommendations);
    }
  }

  /**
   * Update ACF-specific recommendations panel
   */
  function updateACFRecommendationsPanel(acfRecommendations) {
    let $acfPanel = $("#acf-recommendations-panel");

    if (!$acfPanel.length) {
      // Create ACF recommendations section
      const acfSection = `
        <div class="wp-seo-acf-recommendations">
          <h3><span class="dashicons dashicons-admin-links"></span> ACF Field Recommendations</h3>
          <div id="acf-recommendations-panel"></div>
        </div>
      `;
      $(".wp-seo-recommendations").after(acfSection);
      $acfPanel = $("#acf-recommendations-panel");
    }

    $acfPanel.empty();

    if (acfRecommendations.length === 0) {
      $acfPanel.append(
        '<p class="no-issues">🔗 Your ACF fields are wewp-optimized for SEO!</p>'
      );
      return;
    }

    acfRecommendations.forEach(function (rec) {
      const $item = $('<div class="recommendation-item acf-item"></div>');

      $item.append("<h4>" + escapeHtml(rec.title) + "</h4>");
      $item.append(
        '<p class="rec-message">' + escapeHtml(rec.message) + "</p>"
      );

      if (rec.action_items && rec.action_items.length > 0) {
        const $actions = $(
          '<div class="action-items"><strong>Action Items:</strong><ul></ul></div>'
        );
        const $list = $actions.find("ul");

        rec.action_items.forEach(function (action) {
          $list.append("<li>" + escapeHtml(action) + "</li>");
        });

        $item.append($actions);
      }

      $acfPanel.append($item);
    });
  }

  /**
   * Update recommendation panel
   */
  function updateRecommendationPanel(panelType, recommendations) {
    const $panel = $("#" + panelType + "-panel");
    if (!$panel.length) return;

    $panel.empty();

    if (recommendations.length === 0) {
      let message = "";
      switch (panelType) {
        case "priority":
          message =
            "No critical issues found! Your essential SEO elements are in good shape.";
          break;
        case "quick":
          message =
            "No quick wins available. Focus on the priority actions or content improvements.";
          break;
        case "content":
          message =
            "Your content quality is looking good! Keep up the excellent work.";
          break;
      }
      $panel.append('<p class="no-issues">' + message + "</p>");
      return;
    }

    recommendations.forEach(function (rec) {
      const $item = $(
        '<div class="recommendation-item ' + panelType + '-item"></div>'
      );

      $item.append("<h4>" + escapeHtml(rec.title || rec.check) + "</h4>");
      $item.append(
        '<p class="rec-message">' + escapeHtml(rec.message) + "</p>"
      );

      if (rec.actions && rec.actions.length > 0) {
        const $actions = $(
          '<div class="action-items"><strong>Action Items:</strong><ul></ul></div>'
        );
        const $list = $actions.find("ul");

        rec.actions.forEach(function (action) {
          $list.append("<li>" + escapeHtml(action) + "</li>");
        });

        $item.append($actions);
      }

      $panel.append($item);
    });
  }

  /**
   * Refresh full analysis (enhanced with ACF processing notification)
   */
  function refreshAnalysis() {
    if (WP_SEO.isAnalyzing) {
      return;
    }

    WP_SEO.isAnalyzing = true;
    showLoading();

    // Update loading message for ACF
    if (WP_SEO.acfActive) {
      $(".loading-content p").text(
        "Refreshing analysis including ACF fields..."
      );
    }

    $.ajax({
      url: ajaxurl,
      type: "POST",
      data: {
        action: "wp_seo_refresh_analysis",
        post_id: WP_SEO.postId,
        nonce: WP_SEO.nonce,
      },

      success: function (response) {
        if (response.success) {
          updateRealtimeResults(response.data);
          updateCache(response.data);

          let successMessage = "Analysis refreshed successfully!";
          if (WP_SEO.acfActive && response.data.field_details) {
            successMessage += ` (${response.data.field_details.length} ACF fields processed)`;
          }

          showNotification(successMessage, "success");
        } else {
          showNotification(
            "Analysis refresh failed: " + response.data.message,
            "error"
          );
        }
      },
      error: function (xhr, status, error) {
        showNotification("Error refreshing analysis: " + error, "error");
      },
      complete: function () {
        WP_SEO.isAnalyzing = false;
        hideLoading();
      },
    });
  }

  /**
   * Show insights modal/panel (enhanced with ACF insights)
   */
  function showInsights() {
    $.ajax({
      url: ajaxurl,
      type: "POST",
      data: {
        action: "wp_seo_get_insights",
        post_id: WP_SEO.postId,
        nonce: WP_SEO.nonce,
      },
      success: function (response) {
        if (response.success) {
          displayInsightsModal(response.data);
        } else {
          showNotification(
            "Could not load insights: " + response.data.message,
            "error"
          );
        }
      },
      error: function () {
        showNotification("Error loading insights", "error");
      },
    });
  }

  /**
   * Display insights in a modal (enhanced with ACF information)
   */
  function displayInsightsModal(insights) {
    // Create modal HTML with ACF section
    let acfSection = "";
    if (WP_SEO.acfActive && insights.acf_field_breakdown) {
      const acf = insights.acf_field_breakdown;
      acfSection = `
        <div class="insights-section">
          <h3>ACF Integration</h3>
          <div class="insights-grid">
            <div class="insight-item">
              <strong>Fields Processed:</strong> 
              ${acf.total_fields_processed || 0}
            </div>
            <div class="insight-item">
              <strong>Content Sources:</strong> 
              ${acf.content_sources ? acf.content_sources.length : 0}
            </div>
            <div class="insight-item">
              <strong>ACF Word Count:</strong> 
              ${insights.content_distribution?.acf_content_words || 0}
            </div>
            <div class="insight-item">
              <strong>ACF Content %:</strong> 
              ${insights.content_distribution?.acf_content_percentage || 0}%
            </div>
          </div>
        </div>
      `;
    }

    const modalHtml = `
      <div id="wp-seo-insights-modal" class="wp-seo-modal">
        <div class="wp-seo-modal-content">
          <div class="wp-seo-modal-header">
            <h2>SEO Insights</h2>
            <button class="wp-seo-modal-close">&times;</button>
          </div>
          <div class="wp-seo-modal-body">
            <div class="insights-section">
              <h3>Content Metrics</h3>
              <div class="insights-grid">
                <div class="insight-item">
                  <strong>Reading Time:</strong> 
                  ${
                    insights.content_metrics?.readability?.reading_time || "N/A"
                  }
                </div>
                <div class="insight-item">
                  <strong>Average Sentence Length:</strong> 
                  ${
                    insights.content_metrics?.readability
                      ?.avg_sentence_length || "N/A"
                  }
                </div>
                <div class="insight-item">
                  <strong>Total Headings:</strong> 
                  ${insights.content_metrics?.structure?.total_headings || 0}
                </div>
                <div class="insight-item">
                  <strong>Total Images:</strong> 
                  ${insights.content_metrics?.structure?.total_images || 0}
                </div>
              </div>
            </div>
            
            ${acfSection}
            
            <div class="insights-section">
              <h3>Performance Indicators</h3>
              <div class="performance-chart">
                <div class="perf-item">
                  <span class="perf-label">Excellent</span>
                  <span class="perf-value">${
                    insights.performance_indicators?.excellent || 0
                  }</span>
                </div>
                <div class="perf-item">
                  <span class="perf-label">Warning</span>
                  <span class="perf-value">${
                    insights.performance_indicators?.warning || 0
                  }</span>
                </div>
                <div class="perf-item">
                  <span class="perf-label">Poor</span>
                  <span class="perf-value">${
                    insights.performance_indicators?.poor || 0
                  }</span>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    `;

    // Remove existing modal
    $("#wp-seo-insights-modal").remove();

    // Add to body
    $("#wp-seo-analyzer").append(modalHtml);

    // Bind close events
    $("#wp-seo-insights-modal .wp-seo-modal-close, #wp-seo-insights-modal").on(
      "click",
      function (e) {
        if (e.target === this) {
          $("#wp-seo-insights-modal").remove();
        }
      }
    );

    // Show modal
    $("#wp-seo-insights-modal").fadeIn();
  }

  /**
   * Toggle category visibility
   */
  function toggleCategory($header) {
    const $content = $header.next(".category-content");
    const $toggle = $header.find(".category-toggle");
    const $category = $header.parent();

    if ($content.is(":visible")) {
      $content.slideUp();
      $toggle.text("+");
      $category.addClass("collapsed");
    } else {
      $content.slideDown();
      $toggle.text("−");
      $category.removeClass("collapsed");
    }
  }

  /**
   * Toggle check details
   */
  function toggleCheckDetails($header) {
    const $details = $header.next(".check-details");
    const $icon = $header.find(".toggle-icon");

    if ($details.is(":visible")) {
      $details.slideUp();
      $icon.text("▼");
    } else {
      $details.slideDown();
      $icon.text("▲");

      // Load fresh details if needed
      const checkName = $header.closest(".seo-check-item").data("check");
      if (checkName) {
        loadCheckDetails(checkName, $details);
      }
    }
  }

  /**
   * Switch recommendation tab - Fixed to prevent default browser behavior
   */
  function switchRecommendationTab($tab) {
    const targetTab = $tab.data("tab");

    // Remove active class from all tabs and panels
    $(".rec-tab").removeClass("active");
    $(".rec-panel").removeClass("active");

    // Add active class to clicked tab and corresponding panel
    $tab.addClass("active");
    $("#" + targetTab + "-panel").addClass("active");
  }

  /**
   * Load check details
   */
  function loadCheckDetails(checkName, $details) {
    // Implementation for loading fresh check details
    // This could be used for more detailed analysis
  }

  /**
   * Show loading overlay
   */
  function showLoading() {
    $("#wp-seo-loading").show();
  }

  /**
   * Hide loading overlay
   */
  function hideLoading() {
    $("#wp-seo-loading").hide();
  }

  /**
   * Show subtle loading indicator
   */
  function showSubtleLoading() {
    $(".wp-seo-header").addClass("analyzing");
  }

  /**
   * Hide subtle loading indicator
   */
  function hideSubtleLoading() {
    $(".wp-seo-header").removeClass("analyzing");
  }

  /**
   * Show notification
   */
  function showNotification(message, type) {
    // Create notification element
    const $notification = $(
      '<div class="wp-seo-notification wp-seo-notification-' +
        type +
        '">' +
        escapeHtml(message) +
        "</div>"
    );

    // Add to page
    $(".wp-seo-wrapper").prepend($notification);

    // Show with animation
    $notification.slideDown();

    // Auto-hide after 5 seconds
    setTimeout(function () {
      $notification.slideUp(function () {
        $notification.remove();
      });
    }, 5000);
  }

  /**
   * Animate score change
   */
  function animateScoreChange(targetPercentage) {
    const $scoreNumber = $(".score-number");

    const currentPercentage = parseInt($scoreNumber.text()) || 0;
    const startPrecentage = currentPercentage - 5;
    if (startPrecentage < 0) currentPercentage = 0;
    if (startPrecentage === targetPercentage) {
      return;
    }

    const step = targetPercentage > startPrecentage ? 0.1 : -0.1;
    let current = startPrecentage;

    const interval = setInterval(function () {
      current = parseFloat((current + step).toFixed(1));
      $scoreNumber.text(current.toFixed(1) + "%");

      if (
        (step > 0 && current >= targetPercentage) ||
        (step < 0 && current <= targetPercentage)
      ) {
        clearInterval(interval);
        $scoreNumber.text(targetPercentage.toFixed(1) + "%"); // Ensure exact final value
      }
    }, 20);
  }

  /**
   * Update cache
   */
  function updateCache(data) {
    WP_SEO.cache.analysis = data;
    WP_SEO.cache.timestamp = Date.now();
  }

  /**
   * Get cached analysis if valid
   */
  function getCachedAnalysis() {
    if (!WP_SEO.cache.analysis || !WP_SEO.cache.timestamp) {
      return null;
    }

    if (Date.now() - WP_SEO.cache.timestamp > WP_SEO.cache.ttl) {
      return null;
    }

    return WP_SEO.cache.analysis;
  }

  /**
   * Load initial analysis
   */
  function loadInitialAnalysis() {
    // Check if we have recent cached data
    const cached = getCachedAnalysis();
    if (cached) {
      updateRealtimeResults(cached);
      return;
    }

    // Load from server if no cache
    // This would typically be loaded with the page, so we don't need to fetch it again
  }

  /**
   * Add tooltips to elements (enhanced with ACF tooltips)
   */
  function addTooltips() {
    // Add tooltips to metric items
    $(".metric-item").each(function () {
      const $this = $(this);
      const label = $this.find(".metric-label").text();

      let tooltip = "";
      switch (label.toLowerCase()) {
        case "word count":
          tooltip = WP_SEO.acfActive
            ? "Total number of words in your content and ACF fields"
            : "Total number of words in your content";
          break;
        case "reading time":
          tooltip =
            "Estimated time to read your content (200 words per minute)";
          break;
        case "headings":
          tooltip = WP_SEO.acfActive
            ? "Total H1-H6 headings found in your content and ACF WYSIWYG fields"
            : "Total H1-H6 headings found in your content";
          break;
        case "images":
          tooltip = WP_SEO.acfActive
            ? "Total images found in your content and ACF image/gallery fields"
            : "Total images found in your content";
          break;
        case "links":
          tooltip = WP_SEO.acfActive
            ? "Total internal and external links in your content and ACF fields"
            : "Total internal and external links in your content";
          break;
      }

      if (tooltip) {
        $this.attr("title", tooltip);
      }
    });

    // Add ACF-specific tooltips
    if (WP_SEO.acfActive) {
      $(".acf-integration-indicator").attr(
        "title",
        "ACF Integration Active - Field content included in analysis"
      );
    }
  }

  /**
   * Initialize progress bars
   */
  function initializeProgressBars() {
    $(".score-fill").each(function () {
      const $this = $(this);
      const width = $this.css("width");
      $this.css("width", "0").animate({ width: width }, 800);
    });
  }

  /**
   * Setup collapsible sections
   */
  function setupCollapsibleSections() {
    // Auto-collapse sections with good scores
    $(".check-category").each(function () {
      const $category = $(this);
      const $checks = $category.find(".seo-check-item");
      let allPassing = true;

      $checks.each(function () {
        if (!$(this).hasClass("check-pass")) {
          allPassing = false;
          return false;
        }
      });

      if (allPassing && $checks.length > 0) {
        $category.addClass("collapsed");
        $category.find(".category-content").hide();
        $category.find(".category-toggle").text("+");
      }
    });
  }

  /**
   * Setup keyboard navigation
   */
  function setupKeyboardNavigation() {
    // Make elements focusable
    $(".category-header, .check-header, .rec-tab").attr("tabindex", "0");

    // Add keyboard event handlers
    $(".category-header").on("keydown", function (e) {
      if (e.key === "Enter" || e.key === " ") {
        e.preventDefault();
        $(this).click();
      }
    });

    $(".check-header").on("keydown", function (e) {
      if (e.key === "Enter" || e.key === " ") {
        e.preventDefault();
        $(this).click();
      }
    });

    $(".rec-tab").on("keydown", function (e) {
      if (e.key === "Enter" || e.key === " ") {
        e.preventDefault();
        $(this).click();
      }
    });
  }

  /**
   * Escape HTML
   */
  function escapeHtml(text) {
    const div = document.createElement("div");
    div.textContent = text;
    return div.innerHTML;
  }

  /**
   * Refresh individual check
   */
  function refreshIndividualCheck(checkType) {
    $.ajax({
      url: ajaxurl,
      type: "POST",
      data: {
        action: "wp_seo_run_check",
        post_id: WP_SEO.postId,
        check_type: checkType,
        content: getCurrentContent(),
        nonce: WP_SEO.nonce,
      },
      success: function (response) {
        if (response.success) {
          const $checkItem = $(
            '.seo-check-item[data-check="' + checkType + '"]'
          );
          updateCheckItem($checkItem, response.data);
        }
      },
    });
  }

  // Initialize when DOM is ready
  $(document).ready(function () {
    init();
  });

  // Expose public methods
  window.WP_SEO = {
    refresh: refreshAnalysis,
    showInsights: showInsights,
    updateResults: updateRealtimeResults,
    isACFActive: function () {
      return WP_SEO.acfActive;
    },
  };
})(jQuery);
