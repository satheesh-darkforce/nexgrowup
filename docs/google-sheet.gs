/**
 * Saves plan reservations from the website into this Google Sheet.
 *
 * Setup
 * 1. In the Google Sheet open Extensions > Apps Script, delete what is there and paste this file. Save.
 * 2. Deploy > New deployment > type "Web app".
 *    Execute as: Me.   Who has access: Anyone.
 * 3. Allow the permissions, then copy the Web app URL. It ends in /exec.
 * 4. On the website open Admin > Site settings, paste it in "Google Sheet link" and save.
 *
 * After changing this code: Deploy > Manage deployments > Edit > Version: New version.
 * Keep the URL private. Anyone who has it can add rows.
 */
const TAB = 'Reservations';
const COLS = [
  ['ref', 'Ref'], ['date', 'Date'], ['status', 'Status'], ['plan', 'Plan clicked'],
  ['price', 'Price'], ['gst', 'GST 18%'], ['total', 'Total'], ['validity', 'Validity'],
  ['name', 'Name'], ['phone', 'Mobile'], ['email', 'Email']
];

function doPost(e) {
  const lock = LockService.getScriptLock();
  try {
    lock.waitLock(15000);
    const d = JSON.parse(e.postData.contents);
    if (!d.ref || !d.plan || !d.phone) throw new Error('Missing details');

    const book = SpreadsheetApp.getActiveSpreadsheet();
    const sheet = book.getSheetByName(TAB) || book.insertSheet(TAB);
    if (sheet.getLastRow() === 0) {
      sheet.appendRow(COLS.map(c => c[1]));
      sheet.getRange(1, 1, 1, COLS.length).setFontWeight('bold');
      sheet.setFrozenRows(1);
    }

    // The same reservation sent again only updates its status.
    const last = sheet.getLastRow();
    const refs = last > 1 ? sheet.getRange(2, 1, last - 1, 1).getDisplayValues().map(r => r[0]) : [];
    const at = refs.indexOf(String(d.ref));
    if (at >= 0) sheet.getRange(at + 2, 3).setValue(text(d.status));
    else sheet.appendRow(COLS.map(c => typeof d[c[0]] === 'number' ? d[c[0]] : text(d[c[0]])));
    SpreadsheetApp.flush();
    return reply({ ok: true });
  } catch (err) {
    return reply({ ok: false, error: String(err.message || err) });
  } finally {
    lock.releaseLock();
  }
}

/** Opening the URL in a browser shows that the script is running. */
function doGet() { return reply({ ok: true, message: 'Ready' }); }

/** Stored as plain text, so nothing a visitor types can run as a formula. */
function text(v) { return v === undefined || v === null || v === '' ? '' : "'" + String(v).slice(0, 300); }

function reply(o) { return ContentService.createTextOutput(JSON.stringify(o)).setMimeType(ContentService.MimeType.JSON); }
