<?php

use Tests\Support\UploadTestHelper;
use Tests\Support\WebRequestTestHelper;
use verbb\formie\Formie;
use verbb\formie\elements\Form;
use verbb\formie\elements\Submission;
use verbb\formie\enums\SubmissionAuthorityType;
use verbb\formie\helpers\SiteHelper;
use verbb\formie\helpers\UploadAccess;
use verbb\formie\models\HtmlSubmissionRequest;
use verbb\formie\services\Forms;

use craft\models\Site;

// Upload URLs have no site path, so on a site with a path prefix the upload request runs on the primary site,
// while the page's own draft context token was issued on the site the form is on (#3186).

function nonPrimaryUploadSite(): Site
{
    return array_values(array_filter(Craft::$app->getSites()->getAllSites(), fn(Site $site) => !$site->primary))[0];
}

// Each step is its own request in a browser, so don't reuse the form the last step looked up.
function nonPrimaryUploadForm(Form $form, int $siteId): Form
{
    (new ReflectionProperty(Forms::class, '_formLookupCaches'))->setValue(Formie::$plugin->getForms(), []);

    return Formie::$plugin->getForms()->getFormByHandle($form->handle, $siteId);
}

it('attaches an Upload Manager file staged through the upload URL to a submission on a non-primary site', function(): void {
    WebRequestTestHelper::withWebRequestContext(function($request) {
        UploadTestHelper::ensureUploadVolume();
        $sites = Craft::$app->getSites();
        $primary = $sites->getPrimarySite();
        $secondary = nonPrimaryUploadSite();
        $path = new ReflectionProperty(\craft\web\Request::class, '_path');
        $form = formie()->form()
            ->fileUploadField('document', ['restrictFiles' => false, 'displayType' => 'uploadManager'])
            ->settings(['disableCaptchas' => true])
            ->create();

        // The page renders on the secondary site's own URL.
        $sites->setCurrentSite($secondary);
        $path->setValue($request, 'contact');
        $pageForm = nonPrimaryUploadForm($form, (int)$secondary->id);
        $draftContextToken = $pageForm->getDraftContextToken();
        $requestToken = Formie::$plugin->getFormSessions()->issueInitialSession($pageForm)->toArrayRecursive()['tokens']['request'];

        // The Upload Manager posts the page's site and draft context token to the upload URL, which runs on the primary
        // site. Craft only takes real uploaded files, so stage the file the way FileUploadController::actionUpload() does.
        $sites->setCurrentSite($primary);
        $path->setValue($request, 'actions/formie/file-upload/upload');
        $request->setBodyParams(['siteId' => (string)$secondary->id]);
        $uploadForm = nonPrimaryUploadForm($form, SiteHelper::resolveSiteIdFromRequest());
        $uploadForm->setDraftContext((string)$uploadForm->resolveDraftContextToken($draftContextToken));
        $field = $uploadForm->getFieldByHandle('document');
        $asset = UploadTestHelper::seedStagedAsset($uploadForm, $field->uid, 'document', 'issue-3186-' . uniqid() . '.txt', 'non-primary site upload');
        $upload = [
            'assetId' => (int)$asset->id,
            'uploadUid' => Formie::$plugin->getFileUploads()->getTrackedUploadByAssetId((int)$asset->id)['uid'],
            'attachToken' => UploadAccess::issueToken((int)$asset->id, (int)$form->id, $field->uid, purpose: 'attach'),
        ];

        // The submit posts back to the page on the secondary site.
        $sites->setCurrentSite($secondary);
        $path->setValue($request, 'contact');
        nonPrimaryUploadForm($form, (int)$secondary->id);
        $request->setBodyParams([
            'formieHoneypot' => '',
            'formStartedAt' => (string)((int)(microtime(true) * 1000) - 60000),
            'formieUploadPayloadVersion' => 4,
            'handle' => $form->handle,
            'siteId' => (string)$secondary->id,
            'requestToken' => $requestToken,
            'draftContextToken' => $draftContextToken,
            'expectedVersion' => 0,
            'fields' => ['document' => [['uploadUid' => $upload['uploadUid'], 'attachToken' => $upload['attachToken']]]],
        ]);
        $execution = Formie::$plugin->getSubmissionRequests()->executeHtml(new HtmlSubmissionRequest([
            'handle' => $form->handle,
            'siteId' => (int)$secondary->id,
            'requestToken' => $requestToken,
            'draftContextToken' => $draftContextToken,
            'expectedVersion' => 0,
            'uploadPayloadVersion' => 4,
        ]), SubmissionAuthorityType::VISITOR);

        $saved = Submission::find()->formId($form->id)->siteId($secondary->id)->isIncomplete(false)->isSpam(false)->status(null)->one();

        expect($execution->response->success)->toBeTrue()
            ->and($saved?->getFieldValue('document')->ids())->toBe([(int)$upload['assetId']]);
    }, ['method' => 'POST', 'headers' => ['Accept' => 'application/json']]);
});

it('only resolves a draft context token for the site it was issued on', function(): void {
    WebRequestTestHelper::withWebRequestContext(function($request) {
        $sites = Craft::$app->getSites();
        $primary = $sites->getPrimarySite();
        $secondary = nonPrimaryUploadSite();
        $form = formie()->form()->singleLineTextField('name')->create();

        $sites->setCurrentSite($secondary);
        $secondaryForm = nonPrimaryUploadForm($form, (int)$secondary->id);
        $secondaryForm->setDraftContext('url:' . $secondary->id . ':contact');
        $secondaryToken = $secondaryForm->getDraftContextToken();

        $sites->setCurrentSite($primary);
        $primaryForm = nonPrimaryUploadForm($form, (int)$primary->id);
        $primaryForm->setDraftContext('url:' . $primary->id . ':contact');
        $primaryToken = $primaryForm->getDraftContextToken();

        // An action URL, which runs on the primary site, for the form on either site.
        $secondaryOnAction = nonPrimaryUploadForm($form, (int)$secondary->id);
        $primaryOnAction = nonPrimaryUploadForm($form, (int)$primary->id);
        $onAction = [
            $secondaryOnAction->resolveDraftContextToken($secondaryToken),
            $primaryOnAction->resolveDraftContextToken($primaryToken),
            $primaryOnAction->resolveDraftContextToken($secondaryToken),
        ];

        // A page on the secondary site, for the form on the secondary site.
        $sites->setCurrentSite($secondary);
        $secondaryOnPage = nonPrimaryUploadForm($form, (int)$secondary->id);
        $onPage = [
            $secondaryOnPage->resolveDraftContextToken($secondaryToken),
            $secondaryOnPage->resolveDraftContextToken($primaryToken),
        ];

        expect($onAction)->toBe(['url:' . $secondary->id . ':contact', 'url:' . $primary->id . ':contact', null])
            ->and($onPage)->toBe(['url:' . $secondary->id . ':contact', null]);
    });
});
