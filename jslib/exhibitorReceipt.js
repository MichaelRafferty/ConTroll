// Exhibitor Receipt display/email
//  instance of the class must be a javascript variable names exhibitorReceipt
class ExhibitorReceipt {

// items related to requesting space (not approvals)
    #exhibitorRequest = null;
    #exhibitorReveiptBtn = null;
    #receiptContent = null;
    #regionYearId = null;
    #receiptData = null;
    #exhibitorId = null;

// init
    constructor() {
        let id = document.getElementById('exhibitor_receipt');
        if (id != null) {
            this.#exhibitorRequest = new bootstrap.Modal(id, {focus: true, backdrop: 'static'});
            this.#exhibitorReveiptBtn = document.getElementById('exhibitor_receipt_btn');
            this.#receiptContent = document.getElementById('receiptHtml');
        }
    }

// showReceipt - open the receipt modal and fetch it's contents

    showReceipt(regionYearId, exhibitorId = null) {
        let spaceHtml = '';

        this.#regionYearId = regionYearId;
        if (exhibitorId !== null)
            this.#exhibitorId = exhibitorId;

        clear_message('receipt_message_div');
        clear_message();
        let dataobj = {
            regionYearId: regionYearId,
            'type': config['portalType'],
            'name': config['portalName'],
        };
        if (exhibitorId)
            dataobj['exhibitorId'] = exhibitorId;

        let url = 'scripts/exhibitorReceipt.php';
        let _this = this;
        $.ajax({
            url: url,
            data: dataobj,
            method: 'POST',
            success: function (data, textstatus, jqxhr) {
                if (config['debug'] & 1)
                    console.log(data);
                if (data['error'] !== undefined) {
                    show_message(data['error'], 'error', 'receipt_message_div');
                    return;
                }
                checkRefresh(data);
                if (data['success'] !== undefined) {
                    show_message(data['success'], 'success', receipt_message_div);
                }
                if (data['warn'] !== undefined) {
                    show_message(data['warn'], 'warn', 'receipt_message_div');
                }
                _this.drawReceipt(data);
            },
            error: showAjaxError
        })
    }

    // drawReceipt - draw the receipt on the screen
    drawReceipt(data) {
        let html = data['receipt_html'];
        this.#receiptContent.innerHTML = html;
        if (data['emails']) {
            let btns = '';
            let id = document.getElementById('receiptEmailBtns');
            if (id) {
                this.#receiptData = data;
                for (let idx in data['emails']) {
                    btns += "<button class='btn btn-sm btn-primary ms-1 me-1' onclick='exhibitorReceipt.emailReceipt(" + idx + ");'>Email to " + data['emails'][idx] + "</button>";
                }
                id.innerHTML = btns;
            }
        }

        this.#exhibitorRequest.show();
    }

    // email receipt - requires prior saving of data in a private
    emailReceipt(idx) {
        if (this.#receiptData['emails'] && this.#receiptData['emails'].length > idx) {
            let email = this.#receiptData['emails'][idx];
            let tbl = this.#receiptData['receipt_tables'];
            let txt = this.#receiptData['receipt'];
            let exhId = this.#exhibitorId;
            let ryId= this.#regionYearId
            clear_message('receipt_message_div');
            $.ajax({
                url: 'scripts/vendorReceiptEmail.php',
                data: { email: email, text: txt, tables: tbl, exhId: exhId, ryId: ryId },
                method: 'POST',
                success: function (data, textstatus, jqxhr) {
                    if (config['debug'] & 1)
                        console.log(data);
                    if (data['error'] !== undefined) {
                        show_message(data['error'], 'error', 'receipt_message_div');
                        return;
                    }
                    if (data['status'] == 'error')
                        show_message(data['message'], 'error', 'receipt_message_div');
                    checkRefresh(data);
                    if (data['success'] !== undefined) {
                        show_message(data['success'], 'success', 'receipt_message_div');
                    }
                    if (data['warn'] !== undefined) {
                        show_message(data['warn'], 'warn', 'receipt_message_div');
                    }
                },
                error: showAjaxError
            })
        }
    }
}

exhibitorReceipt = null;
// init
function exhibitorReceiptOnLoad() {
    exhibitorReceipt = new ExhibitorReceipt();
}
