# File Upload

Use File Upload when the form should accept one or more files from the person submitting it.

Use File Upload for resumes, supporting documents, images, and attachments. If you only need a URL to a file hosted elsewhere, use Single-Line Text instead.

## Collect a Supporting Document

For a job application, add a File Upload field named **CV**. Choose the upload destination and limit allowed file types and size to the documents you accept. Save the form, upload a small accepted document and submit. Check the saved submission and asset destination, then try a disallowed file and confirm it is rejected. Choose storage access deliberately: a file in a publicly accessible filesystem can be available independently of the submission page.

## Display Types

File Upload supports two display types:

- **File Input (Simple)** — native browser file input with an uploaded-file summary. Files upload when the form is submitted.
- **Upload Manager (Advanced)** — drag-and-drop zone with async staged uploads, progress, remove, and reorder controls. Files upload immediately to Craft via the Formie upload endpoints and are stored as asset IDs until the form is submitted.

Existing forms default to **File Input (Simple)**.

Choose **Upload Manager (Advanced)** when you want immediate feedback, drag-and-drop, or the ability to remove staged files before submit. Choose **File Input (Simple)** when you want the smallest front-end footprint or standard browser file-picker behaviour.

## Key Settings

- **Display Type** - Choose Simple or Advanced upload UI.
- **Upload location** - Choose the asset volume and subpath where files should be saved.
- **File count limit** - Restrict how many files can be uploaded.
- **File size limits** - Set minimum and maximum file sizes.
- **Allowed file kinds** - Restrict uploads to the file types the form actually needs.
- **Filename format** - Control how uploaded assets are named.
- **Notification attachments** - Allow uploaded files to be attached to email notifications when the notification is configured to include them.

### Allowed File Types

Formie uses Craft's `allowedFileExtensions` setting for both upload display types. To accept an additional extension, add it to `extraAllowedFileExtensions` in `config/general.php`. Use Craft's `extraFileKinds` setting to add the extension to an existing file type or define a new type that appears in **Allowed File Types**.

When **Restrict File Types** is enabled, an extension must be allowed by both Craft and one of the field's selected types. The **Permitted extensions** list updates as you select types and shows only extensions allowed by Craft. If your selection permits none, a notice prompts you to select a type. Turning restrictions off accepts any extension allowed by Craft, without requiring a file-kind mapping. A file's MIME type does not override these extension settings, and there is no separate Formie-wide extension list to configure.

File types are checked by extension, which doesn’t tell you whether a file is safe to open. To check each upload with an antivirus scanner before it’s stored, follow [Scanning File Uploads for Malware](/guides/developers/scanning-file-uploads-for-malware).

### Upload Subpaths and Filenames

Use the Variable Picker to add references to the upload subpath and filename format. For example, `applications/{form:handle}/{submission:id}` groups uploads by form and saved submission. Folder segments are sanitised before creation; invalid or unresolved subpaths are rejected. A submission without an ID can use temporary storage until its final destination is available.

These settings resolve references only. Twig expressions, filters and object-template shorthand are not evaluated. Use a [custom variable source](/developers/custom-variable-sources) when your destination needs a value computed by PHP.

To group uploads by the submitting user's name and ID, select **Kebab Case** for the user full name variable:

```text
{user:fullName;transform=kebab}-{user:id}
```

For a user named Ada Lovelace with ID 123, this creates the folder `ada-lovelace-123`. The form must collect the submitting user, and the person submitting must be logged in for these user values to resolve.

## Submitted Value

File Upload stores references to uploaded Craft assets. In templates, exports, summaries and integrations, treat the value as uploaded asset data rather than the original browser file input.

Both display types submit the same asset ID payload. **Upload Manager (Advanced)** stages uploads immediately and writes asset IDs into hidden inputs as each file completes. **File Input (Simple)** uploads files during submission processing.

While an **Upload Manager (Advanced)** field still has files uploading, client-side validation stops the form from submitting and asks the visitor to wait. A file that failed to upload stops the form the same way, and asks the visitor to remove it, so the form isn't sent without it. With **Disable Submit Button Until Valid** enabled, the submit button stays disabled until those uploads finish and any failed files are removed. Client-rendered forms check the same things when the visitor submits.

### Asset Retention

Each File Upload field can define **Asset Data Retention** in the field settings. When enabled, Formie deletes uploaded assets for that field after the configured duration while keeping the submission record. This is separate from the form-level **Data Retention** setting, which deletes entire submissions.

Retention is processed by the `./craft formie/cron/run` or `./craft formie/gc/run` console commands. Schedule one of these on cron for production sites. Craft garbage collection provides a best-effort fallback on web requests.

For GraphQL mutations, File Upload fields accept an array of `FileUploadInput` values. You can pass base64 file data for new uploads or asset IDs for existing assets (including assets staged via the Formie upload endpoints). See [Create Submissions](/graphql/create-submissions#file-upload-fields).

## Multipage Forms and Drafts

Once Formie has saved an incomplete submission or draft, uploaded files remain available when visitors move between form pages or reload the page. This happens, for example, after clicking **Next**, using save-and-resume, or editing an existing submission.

Uploading files without advancing the form or saving a draft does not survive a full page reload. The staged assets may still exist temporarily in Craft, but the form is not re-rendered with their asset IDs until submission or draft context is restored.

## Theme Config

The File Upload field can be targeted with the `fileUpload` theme config key.

See [File Upload Field theme config](/reference/theme-tag-reference#file-upload-field) for the full list of field-specific theme tags.

```twig
{{ craft.formie.renderForm('contactForm', {
    themeConfig: {
        fileUpload: {
            fieldInput: {
                attributes: {
                    class: 'my-file-input',
                },
            },
            fieldDropzone: {
                attributes: {
                    class: 'my-upload-dropzone',
                },
            },
            fieldFileList: {
                attributes: {
                    class: 'my-upload-list',
                },
            },
            fieldSummaryContainer: {
                attributes: {
                    class: 'my-file-summary',
                },
            },
        },
    },
}) }}
```

`fieldDropzone` and `fieldFileList` apply to **Upload Manager (Advanced)** fields. `fieldInput` and `fieldSummaryContainer` apply to **File Input (Simple)** fields.

Use theme config for class and attribute changes. Use a template override only when the upload input, hidden inputs or file summary markup needs to change.

For full Tailwind, Bootstrap and other framework examples, see [Formie theme configs](https://github.com/verbb/formie-theme-configs).

## Front-End Reference

Custom-rendered forms must use `multipart/form-data`; otherwise the browser will not send selected files. If you override the field markup, preserve the upload input and hidden asset inputs Formie needs to synchronize uploaded assets.

- [File Upload](https://docs.verbb.io/formie/browser/ui-reference/fields/file-upload)
- [Upload manager module](https://docs.verbb.io/formie/browser/modules/field/upload-manager)

## Related Fields

- Use [Single-Line Text](/fields/single-line-text) if the user only needs to provide a URL to a file hosted elsewhere.
