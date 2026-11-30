# Reports

::: tip
For a getting-started walkthrough, see [Saved reports and scheduled delivery](/guides/submissions-workflows/saved-reports-and-scheduled-delivery).
:::

Reports let you save a set of submission filters, columns and charts so you can review the same information again. For example, you can track how many enquiries arrived last week, grouped by form and excluding spam, then export the results without setting up the filters each time.

Open **Formie → Reports** to create and run reports. Reports are saved in your Craft installation’s database, so anyone with the **Manage reports** permission can create and change them on any environment, including production sites with admin changes turned off.

## What a Report Includes

Each report combines:

| Area | What it controls |
| --- | --- |
| **General** | Name, handle, and which forms are included |
| **Filters** | Date windows (new reports default to the last month), complete/incomplete/spam, statuses, and more |
| **Columns** | Which submission attributes and fields appear in the table and export |
| **Display** | Chart type and summary layout on the report run screen |
| **Export** | Export filename pattern (with variable tokens) |
| **Scheduled** | Links to [scheduled email delivery](/reports/scheduled-reports) for this report |

Running a report shows summary counts, a trend chart, and a paginated submissions table. **Export** downloads submission data using the report’s current filters and column settings.

Combined fields use readable text in both the table and exported cells: a Name can read `Jane Smith`, and an Address uses comma-separated parts. With **Choose fields manually**, select the combined Name, Address or Group column, individual sub-fields, or both. Empty sub-fields keep their own cells, so subsequent values stay in the correct columns.

## Parent Field Columns

With **All Form Fields**, use **Parent Field Columns** on the **Display** tab to choose how fields that support report subcolumns appear in the report table and exports:

| Option | Columns included |
| --- | --- |
| Single Column | One readable column per field. This is the default. |
| Separate Columns | A separate column for each enabled part, such as first name, last name, city and country, or each field inside a Group. |
| Both | The combined column and each enabled subfield. |

New fields and newly enabled subfields are included automatically. Name, Address and Group fields offer report subcolumns. A Name configured as a single input, and fields without report subcolumn support, keep their ordinary column in every mode. Custom field types can opt into subcolumns through the [custom field API](docs:developers/custom-field/overview). This setting does not change fields selected with **Choose fields manually**.

## Field Order

On the **Columns** tab, choose a **Field Order** for the report table and exports. This is separate from **Form Fields**, so you can include every field or select a smaller set with any ordering option.

| Field Order | Behaviour |
| --- | --- |
| **Form layout** | Follows each form's page, row and field positions, including later layout changes. This is the default for automatic reports. |
| **Alphabetical** | Sorts field columns by their labels, A–Z, including any custom column labels. |
| **Custom** | Keeps the order you arrange in the report editor. |

Switching to **Custom** keeps the currently displayed order. Dragging a column also switches to Custom. Automatic sorting only changes field columns; submission attributes such as ID and Date Created keep their positions.

With **All Form Fields** and **Custom**, the editor shows every included field for you to arrange. Fields added to the form later appear at the end of the report. Choose **Choose fields manually** if you want to exclude individual fields instead.

## Export Formats

From the report run screen, choose **Export** and pick a file type:

| Format | Typical use |
| --- | --- |
| **Excel** (`.xlsx`) | Spreadsheets and sharing with non-technical teams |
| **CSV** (`.csv`) | Universal tabular import |
| **JSON** (`.json`) | Feeds and developer tooling |
| **XML** (`.xml`) | Structured interchange |
| **Text** (`.txt`) | Plain tab-separated output |

The file extension is added automatically from the format you choose. The **Export Filename** setting on the report editor controls the basename only — not the extension.

When columns share a label, exports add numbered suffixes such as `Value (2)` to keep every column distinct. Existing labels are preserved, so a suffix already used by another column is skipped. This applies to spreadsheet headings, JSON keys and XML column names; the report’s saved labels are unchanged.

[Scheduled reports](/reports/scheduled-reports) attach exports in the **File Type** you choose on each schedule (CSV, Excel, JSON, XML, or text). That uses the same export engine as on-demand downloads.

## Large Exports

Reports with more submissions than the **Report Async Export Row Threshold** (**Settings → Submissions**, default **1000**) are exported in the background via Craft’s queue. The control panel shows an **Exporting…** state while the export runs, and your download starts automatically when it is ready. If you leave the control panel before it finishes, a backup email with a download link is sent to your account email address when Craft’s mailer is configured.

All export formats write rows incrementally to disk, including Excel, JSON and XML. Formie records the matching submission IDs before exporting so new submissions cannot shift rows between batches. Field values are read as each batch is processed; submissions that are deleted or no longer match the filters are omitted. Scheduled reports still attach small exports to the summary email; when an export exceeds the **Maximum Email Attachment Size** (**Settings → Notifications**), the email includes a signed download link instead.

If a queue worker stops during an export, retry the failed job in Craft’s queue. The retry rebuilds the unfinished file and removes abandoned spreadsheet parts. Completed exports retain their existing download links when a job is repeated. If the backup email fails, the completed file remains available in the control panel.

Download links expire after **Report Interactive Export Expiry** or **Report Scheduled Export Expiry** (**Settings → Submissions**, defaults 72 and 48 hours). **Single-Use Report Export Downloads** is enabled by default so each signed email link works once; control panel auto-downloads use a separate authenticated route and do not invalidate email links.

## Reports vs the Submissions Index

| | Submissions index | Reports |
| --- | --- | --- |
| **Purpose** | Day-to-day submission management | Saved analysis and recurring output |
| **Filters** | Per-session element index filters | Saved, reusable filter sets |
| **Export** | One-off export from your current view, adjustable before downloading | Export using the report's saved filters and columns |
| **Email delivery** | — | [Scheduled reports](/reports/scheduled-reports) (configurable file type) |

If you only need a one-off file, [export from the submissions index](/submissions/submissions#export-submission-data). If you need the same view every Monday morning, save a report and attach a scheduled delivery. Both produce the same file formats and use the same background processing for large exports.

## Export Filename

On the report editor **Export** tab, set **Export Filename** to control the basename for downloads and scheduled attachments.

The default pattern is `formie-report-{handle}-{timestamp}`. Use the variable picker to insert tokens such as:

- `{name}` and `{handle}` — report title and handle
- `{timestamp}` — current date and time when the file is generated
- General and site tokens from the same picker used elsewhere in Formie

Tokens are resolved when the export runs, not when you save the report.

## Permissions

Reports use dedicated Craft user permissions. See [Permissions](/get-started/permissions) for the rest of Formie's permissions.

| Permission | Allows |
| --- | --- |
| **Access reports** | View the Reports section and run saved reports |
| **Manage reports** | Create, edit, and delete reports; export data |
| **View scheduled reports** | Inspect saved deliveries under **Settings → Scheduled Reports** |
| **Send scheduled report test emails** | Send a saved scheduled report to your own email address |

Only administrators can change or delete a report with scheduled deliveries, because a schedule sends the report’s data to its recipients regardless of who can view those forms.

For saved report exports, select **Export submissions** beneath **Access reports**. This also allows exporting from the submissions index without full manage access. To allow only submissions index exports, select **Export submissions** beneath **Access submissions** instead; Reports access is not required.

## Reports on Different Environments

Each Craft installation keeps its own reports and scheduled deliveries, because they refer to forms, which are also stored in the database. A report created on production stays on production. Copying a database copies its reports along with its forms, so they keep pointing at the right ones.
