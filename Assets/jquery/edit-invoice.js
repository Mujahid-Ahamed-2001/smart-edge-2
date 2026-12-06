function openModal2(url, title = "Modal"){
  $("#modal2").iziModal('destroy');
  $("#modal2").iziModal({
      width: "75%",
      overlayClose: true,
      iframe: true,
      iframeURL: url,
      fullscreen: true,
      openFullscreen: false,
      borderBottom: false,
      borderRadius:"10px",
      overlayColor: 'rgba(0, 0, 0, 0.8)',
      responsive: true,
      // iframeHeight: "75vh"
      iframeHeight: window.innerHeight * 0.9
  });
  $("#modal2").iziModal('open');
}
function openModal3(url, title = "Modal"){
  $("#modal3").iziModal('destroy');
  $("#modal3").iziModal({
      width: "75%",
      overlayClose: true,
      iframe: true,
      iframeURL: url,
      fullscreen: true,
      openFullscreen: false,
      borderBottom: false,
      borderRadius:"10px",
      overlayColor: 'rgba(0, 0, 0, 0.8)',
      responsive: true,
      // iframeHeight: "75vh"
      iframeHeight: window.innerHeight * 0.8
  });
  $("#modal3").iziModal('open');
}
function getShops(){
    
}
$(document).on('click', '.open-modal2', function (e) {
    e.preventDefault();
    let url = $(this).attr('href');
    let title = $(this).data('title') || 'Company';
    openModal2(url,title);
  });

  // Use delegated event handling for both static and dynamic links
  $(document).on("click", ".modal3-open", function (e) {

      e.preventDefault();
      e.stopPropagation();

      let url = $(this).attr("href");
      let title = $(this).data("title") || "Company";

      parent.openModal3(url, title);

  });
$(document).ready(function () {
    $("#toggleSerialNo").on("change", function () {
        const showSerialNo = $(this).is(":checked");

        $(".serial-column").toggleClass("d-none", !showSerialNo);
    });

    


});

$(document).ready(function () {

    if (typeof CKEDITOR !== "undefined") {

        if (
            $("#sales_details").length &&
            !CKEDITOR.instances.sales_details
        ) {
            CKEDITOR.replace("sales_details", {
                height: 100,
                resize_enabled: true
            });
        }

        if (
            $("#invoice_remark_note").length &&
            !CKEDITOR.instances.invoice_remark_note
        ) {
            CKEDITOR.replace("invoice_remark_note", {
                height: 145,
                resize_enabled: false
            });
        }

    }

    /* =====================================
       TAB SWITCHING WITH ANIMATION
    ===================================== */

    $(".invoice-tab-btn").on("click", function () {

        var targetPanel = $(this).data("tab");

        if ($(this).hasClass("active")) {
            return;
        }

        $(".invoice-tab-btn")
            .removeClass("active")
            .attr("aria-selected", "false");

        $(this)
            .addClass("active")
            .attr("aria-selected", "true");

        $(".invoice-tab-panel")
            .removeClass("active")
            .prop("hidden", true);

        var panel = $("#" + targetPanel);

        if (!panel.length) {
            return;
        }

        panel.prop("hidden", false);

        void panel[0].offsetWidth;

        panel.addClass("active");

        // Check remark heights after the panel becomes visible
        if (targetPanel === "remarksPanel") {
            requestAnimationFrame(function () {
                checkRemarkOverflow();
            });
        }

    });




    /* =====================================
       CLEAR REMARK EDITOR
    ===================================== */

    $("#clearRemarkBtn").on("click", function () {

        if (
            typeof CKEDITOR !== "undefined" &&
            CKEDITOR.instances.invoice_remark_note
        ) {
            CKEDITOR.instances.invoice_remark_note.setData("");
        }

    });


    /* =====================================
       ADD REMARK TO HISTORY
       FRONT-END DEMO ONLY
    ===================================== */

    $("#addRemarkBtn").on("click", function () {

        var editor = CKEDITOR.instances.invoice_remark_note;

        if (!editor) {
            alert("Remark editor is not initialized.");
            return;
        }

        var remarkHtml = editor.getData();

        // Validate remark content
        var tempDiv = document.createElement("div");
        tempDiv.innerHTML = remarkHtml;

        var plainText = (tempDiv.textContent || tempDiv.innerText || "")
            .replace(/\u00a0/g, " ")
            .trim();

        if (!plainText) {
            alert("Please enter a remark.");
            editor.focus();
            return;
        }

        var now = new Date();

        var remarkDate = now.toLocaleDateString("en-GB", {
            day: "2-digit",
            month: "long",
            year: "numeric"
        }) + ", " + now.toLocaleTimeString("en-US", {
            hour: "2-digit",
            minute: "2-digit"
        });

        var addedBy = "Current User";

        // Create remark item
        var item = $("<div>")
            .addClass("invoice-remark-item user-remark");

        // Date and user
        var meta = $("<div>")
            .addClass("invoice-remark-meta")
            .append(
                $("<span>").text(addedBy + " - " + remarkDate)
            );

        // Remark bubble
        var bubble = $("<div>")
            .addClass("invoice-remark-bubble");

        // Remark content
        var content = $("<div>")
            .addClass("invoice-remark-content")
            .html(remarkHtml);

        // Expand button
        var expandButton = $("<button>", {
            type: "button",
            class: "invoice-remark-expand",
            "aria-label": "Expand remark",
            "aria-expanded": "false"
        }).append(
            $("<i>").addClass("ti ti-chevron-down")
        );

        bubble.append(content, expandButton);
        item.append(meta, bubble);

        // Add newest remark at the top
        $("#invoiceRemarksList").prepend(item);
        // Update remarks count
        var remarkCount = $("#invoiceRemarksList .invoice-remark-item").length;

        $("#remarksCount").text(remarkCount);

        // Clear editor
        editor.setData("");

        // Recheck overflow
        checkRemarkOverflow();

    });



});

function checkRemarkOverflow() {

    $("#invoiceRemarksList .invoice-remark-item").each(function () {

        var item = $(this);
        var content = item.find(".invoice-remark-content");
        var button = item.find(".invoice-remark-expand");

        if (!content.length || !button.length) {
            return;
        }

        // Temporarily remove height restriction to measure full content
        content.css("max-height", "none");

        var contentHeight = content[0].scrollHeight;

        // Restore CSS-controlled height
        content.css("max-height", "");

        if (contentHeight > 110) {
            button.css("display", "flex");
        } else {
            button.hide();
            item.removeClass("expanded");
            button.attr("aria-expanded", "false");
        }

    });

}


// Expand / collapse remark
$(document).on("click", ".invoice-remark-expand", function () {

    var button = $(this);
    var item = button.closest(".invoice-remark-item");

    var isExpanded = item.hasClass("expanded");

    item.toggleClass("expanded", !isExpanded);

    button.attr("aria-expanded", !isExpanded);

    button.attr(
        "aria-label",
        isExpanded ? "Expand remark" : "Collapse remark"
    );

});


// Initial check
$(document).ready(function () {
    checkRemarkOverflow();
});