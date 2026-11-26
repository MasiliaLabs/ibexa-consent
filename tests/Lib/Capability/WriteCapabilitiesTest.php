<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Tests\Lib\Capability;

use Masilia\Contracts\IbexaAi\Os\Risk;
use Masilia\IbexaConsent\Capability\ConsentCreateCapability;
use Masilia\IbexaConsent\Capability\ConsentDiscardCapability;
use Masilia\IbexaConsent\Capability\ConsentEditCapability;
use Masilia\IbexaConsent\Capability\ConsentPublishCapability;
use Masilia\IbexaConsent\Policy\PolicyPatch;
use Masilia\IbexaConsent\Tests\Support\CapabilityWorld;
use PHPUnit\Framework\TestCase;

/** What the assistant changes in the cookie policies: asked first, refused when it makes no sense, and only for the sites the roles let it change. */
final class WriteCapabilitiesTest extends TestCase
{
    private function create(CapabilityWorld $w): ConsentCreateCapability
    {
        return new ConsentCreateCapability($w->scope, $w->documents, $w->initializer);
    }

    private function edit(CapabilityWorld $w): ConsentEditCapability
    {
        return new ConsentEditCapability($w->scope, $w->documents, $w->patch, $w->validator, $w->editor, $w->initializer);
    }

    private function publish(CapabilityWorld $w): ConsentPublishCapability
    {
        return new ConsentPublishCapability($w->scope, $w->documents, $w->validator, $w->editor, $w->publisher);
    }

    private function discard(CapabilityWorld $w): ConsentDiscardCapability
    {
        return new ConsentDiscardCapability($w->scope, $w->editor, $w->publisher);
    }

    /** @param list<array<string, mixed>> $operations @return array<string, mixed> */
    private static function ops(array $operations): array
    {
        return ['site' => 'mattcch_group', 'operations' => $operations];
    }

    public function testTheLevelsOfRiskAndTheRightsAreTheOnesOfTheAdmin(): void
    {
        $w = new CapabilityWorld();
        $expected = [
            [$this->create($w), Risk::WRITE],
            [$this->edit($w), Risk::WRITE],
            [$this->publish($w), Risk::WRITE],
            [$this->discard($w), Risk::DESTRUCTIVE],
        ];

        foreach ($expected as [$capability, $risk]) {
            self::assertSame($risk, $capability->risk(), $capability->name());
            self::assertTrue($risk->needsApproval());
            self::assertSame([['masilia_consent', 'manage']], $capability->requires(), $capability->name());
            self::assertNotSame([], $capability->examples(), $capability->name());
        }
    }

    public function testAnyWriteIsRefusedForARoleThatMayOnlyView(): void
    {
        $w = new CapabilityWorld(['view' => ['mattcch_group']]);

        foreach ([$this->create($w), $this->edit($w), $this->publish($w), $this->discard($w)] as $capability) {
            self::assertStringContainsString('do not allow you to manage', (string) $capability->validate(['site' => 'mattcch_group', 'operations' => [['op' => 'set_style', 'field' => 'theme', 'value' => 'dark']]]), $capability->name());
        }
        $answer = $this->edit($w)->execute(self::ops([['op' => 'set_style', 'field' => 'theme', 'value' => 'dark']]));
        self::assertFalse($answer->success);
        self::assertSame([], $w->writer->saved, 'nothing is written for a site the role may not change');
    }

    // ---- consent.create

    public function testASiteWithoutAPolicyGetsTheDefaultOneAsADraft(): void
    {
        $w = new CapabilityWorld(null, false);
        $create = $this->create($w);

        self::assertNull($create->validate(['site' => 'mattcch_group']));
        $text = $create->preview(['site' => 'mattcch_group'])->toApprovalText(Risk::WRITE);
        self::assertStringContainsString('Categories: necessary, preferences, analytics, marketing', $text);
        self::assertStringContainsString('Texts in: en, fr', $text);
        self::assertStringContainsString('visitors see nothing until the policy is published', $text);

        $answer = $create->execute(['site' => 'mattcch_group']);
        self::assertTrue($answer->success);
        self::assertCount(1, $w->writer->created);
        self::assertSame('mattcch_group', $w->writer->created[0][0]->siteIdentifier);
        self::assertSame(['en', 'fr'], $answer->data['languages']);
    }

    public function testASiteThatHasAPolicyIsNotCreatedAgain(): void
    {
        $w = new CapabilityWorld();

        self::assertStringContainsString('has a cookie policy already: change it with consent.edit', (string) $this->create($w)->validate(['site' => 'mattcch_group']));
        self::assertFalse($this->create($w)->execute(['site' => 'mattcch_group'])->success);
        self::assertSame([], $w->writer->created);
    }

    // ---- consent.edit

    public function testTheEditorOfTheAdminAndTheAssistantSaveTheSameDocument(): void
    {
        $w = new CapabilityWorld();
        $edit = $this->edit($w);
        $arguments = self::ops([
            ['op' => 'set_text', 'language' => 'fr', 'key' => 'title', 'value' => 'Vos cookies'],
            ['op' => 'set_style', 'field' => 'theme', 'value' => 'dark'],
            ['op' => 'add_cookie', 'pattern' => '_pref_*', 'category' => 'analytics'],
        ]);

        self::assertNull($edit->validate($arguments));
        $answer = $edit->execute($arguments);

        self::assertTrue($answer->success, $answer->message);
        self::assertSame(3, $answer->data['changes']);
        self::assertCount(1, $w->writer->saved);
        $saved = $w->writer->saved[0];
        self::assertSame(['policy', 'texts', 'categories', 'services', 'cookies'], array_keys($saved), 'the keys the API takes');
        self::assertSame('Vos cookies', $saved['texts']['fr']['title']);
        self::assertSame('dark', $saved['policy']['style']['theme']);
        self::assertSame(['my_pref', '_pref_*'], array_column($saved['cookies'], 'pattern'));
        self::assertSame([], $w->validator->validate($saved), 'what is saved is what the API would have accepted');
        self::assertStringContainsString('Nothing is live until consent.publish', $answer->message);
        self::assertTrue($answer->data['has_changes_since_publication']);
    }

    public function testThePreviewIsOneLinePerChangeAndSaysNothingIsLiveYet(): void
    {
        $w = new CapabilityWorld();
        $before = $w->documents->read($w->site())['texts']['fr']['title'];
        $preview = $this->edit($w)->preview(self::ops([
            ['op' => 'set_text', 'language' => 'fr', 'key' => 'title', 'value' => 'Vos cookies'],
            ['op' => 'set_style', 'field' => 'position', 'value' => 'top'],
        ]));

        self::assertSame('Edit the cookie policy: 2 change(s)', $preview->title);
        self::assertSame([['Site', 'Mattcch (mattcch_group)'], ['fr · title', '«' . $before . '» → «Vos cookies»'], ['style · position', '«bottom» → «top»']], $preview->rows);
        self::assertStringContainsString('visitors see nothing until the policy is published', $preview->toApprovalText(Risk::WRITE));
    }

    public function testInABatchTheEditIsShownOnTheDefaultPolicyThatTheCreationMakes(): void
    {
        // the card is made before consent.create has run: the site has no policy yet
        $w = new CapabilityWorld(null, false);
        $preview = $this->edit($w)->preview(self::ops([
            ['op' => 'set_text', 'language' => 'fr', 'key' => 'title', 'value' => 'Vos cookies'],
            ['op' => 'set_category_text', 'identifier' => 'analytics', 'language' => 'fr', 'key' => 'name', 'value' => 'Mesure d\'audience'],
            ['op' => 'set_category_default', 'identifier' => 'analytics', 'enabled' => true],
            ['op' => 'set_style', 'field' => 'theme', 'value' => 'dark'],
        ]));

        self::assertSame('Edit the cookie policy: 4 change(s)', $preview->title, 'the operations on the default categories are not dropped');
        self::assertSame([['Site', 'Mattcch (mattcch_group)'], ['Applied to', 'the default policy that consent.create makes']], array_slice($preview->rows, 0, 2));
        $before = $w->initializer->defaultDocument(['en', 'fr'])['texts']['fr']['title'];
        self::assertContains(['fr · title', '«' . $before . '» → «Vos cookies»'], $preview->rows, 'the "before" is the default text, not "(empty)"');
        self::assertContains(['category analytics · on by default', '«no» → «yes»'], $preview->rows);
        self::assertSame([], $w->writer->created, 'a preview writes nothing');
    }

    public function testThePolicyOfAnExistingSiteIsNotLabelledAsTheDefaultOne(): void
    {
        $preview = $this->edit(new CapabilityWorld())->preview(self::ops([['op' => 'set_style', 'field' => 'theme', 'value' => 'dark']]));

        self::assertNotContains(['Applied to', 'the default policy that consent.create makes'], $preview->rows);
    }

    public function testTheDefaultDocumentIsWhatTheCreationWrites(): void
    {
        $w = new CapabilityWorld(null, false);
        $default = $w->initializer->defaultDocument(['en', 'fr']);

        self::assertTrue($w->initializer->initialize('mattcch_group', ['en', 'fr']));
        [$record, $texts, $categories] = $w->writer->created[0];
        self::assertSame($default['texts'], $texts);
        self::assertSame($default['categories'], $categories);
        self::assertSame($record->retentionDays, $default['policy']['retentionDays']);
        self::assertSame($record->cookieName, $default['policy']['cookieName']);
        self::assertSame([], $default['services']);
        self::assertSame([], $default['cookies']);
    }

    public function testAnEditThatChangesNothingSaysSoAndWritesNothing(): void
    {
        $w = new CapabilityWorld();
        $same = $w->documents->read($w->site())['texts']['en']['title'];
        $arguments = self::ops([['op' => 'set_text', 'language' => 'en', 'key' => 'title', 'value' => $same]]);

        self::assertSame('Edit the cookie policy: nothing changes', $this->edit($w)->preview($arguments)->title);
        $answer = $this->edit($w)->execute($arguments);
        self::assertTrue($answer->success);
        self::assertStringContainsString('Nothing changed', $answer->message);
        self::assertSame([], $w->writer->saved);
    }

    public function testOneWrongOperationRefusesTheWholeCallAndNothingIsSaved(): void
    {
        $w = new CapabilityWorld();
        $arguments = self::ops([
            ['op' => 'set_text', 'language' => 'fr', 'key' => 'title', 'value' => 'Fine'],
            ['op' => 'set_text', 'language' => 'ar', 'key' => 'title', 'value' => 'Not a language of the site'],
        ]);

        $problem = (string) $this->edit($w)->validate($arguments);
        self::assertStringContainsString('operations[1] set_text: "language" is one of the languages of the site: en, fr', $problem);
        self::assertStringEndsWith('Nothing was changed.', $problem);
        self::assertFalse($this->edit($w)->execute($arguments)->success);
        self::assertSame([], $w->writer->saved);
    }

    public function testWhatTheValidatorRefusesInTheResultingPolicyIsRefusedWithTheFieldThatIsWrong(): void
    {
        $w = new CapabilityWorld();
        // a service that is on and has no id: the policy would not be valid (the id is to be asked of the user, never invented)
        $problem = (string) $this->edit($w)->validate(self::ops([['op' => 'add_service', 'provider' => 'matomo']]));

        self::assertStringContainsString('The policy would not be valid: services.1.settings:', $problem);
        self::assertSame([], $w->writer->saved);

        $filled = $this->edit($w)->validate(self::ops([['op' => 'add_service', 'provider' => 'matomo', 'settings' => ['url' => 'https://stats.example.org', 'site_id' => '4']]]));
        self::assertNull($filled);
    }

    public function testTheCallIsCheckedForItsSizeAndForThePolicyItNeeds(): void
    {
        $w = new CapabilityWorld();
        $edit = $this->edit($w);
        $one = ['op' => 'set_style', 'field' => 'theme', 'value' => 'dark'];

        self::assertStringContainsString('1 to 100 operations', (string) $edit->validate(self::ops([])));
        self::assertStringContainsString('1 to 100 operations', (string) $edit->validate(self::ops(array_fill(0, 101, $one))));
        self::assertStringContainsString('has no cookie policy yet: create it with consent.create first', (string) $this->edit(new CapabilityWorld(null, false))->validate(self::ops([$one])));
    }

    public function testTheSchemaOffersEveryOperationAndTheDescriptionExplainsEachOne(): void
    {
        $edit = $this->edit(new CapabilityWorld());
        $schema = $edit->inputSchema();

        self::assertSame(PolicyPatch::OPERATIONS, $schema['properties']['operations']['items']['properties']['op']['enum']);
        foreach (PolicyPatch::OPERATIONS as $operation) {
            self::assertStringContainsString($operation, $edit->description(), sprintf('the model is told what "%s" takes', $operation));
        }
        // every property an operation reads is in the schema, or the model would not send it
        $properties = array_keys($schema['properties']['operations']['items']['properties']);
        foreach (['language', 'key', 'field', 'value', 'identifier', 'name', 'provider', 'instance', 'category', 'enabled', 'settings', 'pattern', 'vendor', 'lifetime'] as $name) {
            self::assertContains($name, $properties);
        }
        self::assertSame('boolean', $schema['properties']['operations']['items']['properties']['enabled']['type']);
        // learned from the selftest on the real database: a category added in one language cannot be published until it is named in the others
        self::assertStringContainsString('named in that language ONLY', $edit->description());
        self::assertStringContainsString('set_category_text', (new \Masilia\IbexaConsent\Skill\ConsentSkill())->instructions());
    }

    // ---- consent.publish

    public function testTheFirstPublicationGoesLiveAsVersionOneAndTheCacheOfTheSiteIsPurged(): void
    {
        $w = new CapabilityWorld();
        $publish = $this->publish($w);

        self::assertNull($publish->validate(['site' => 'mattcch_group']));
        $preview = $publish->preview(['site' => 'mattcch_group']);
        self::assertContains(['Live now', 'nothing: no version is live yet'], $preview->rows);
        self::assertContains(['After', 'version 1'], $preview->rows);
        self::assertStringContainsString('goes live on the site for all its visitors', implode(' ', $preview->notes));
        self::assertStringContainsString('it goes live for all visitors', $preview->title, 'the title is what a batch card always shows');

        $answer = $publish->execute(['site' => 'mattcch_group']);
        self::assertTrue($answer->success, $answer->message);
        self::assertSame(1, $answer->data['version']);
        self::assertSame(['mattcch_group'], $w->purger->purged);
    }

    public function testTheWarningThatVisitorsAreAskedAgainIsInTheTitleWhateverTheStateOfTheWorkingCopy(): void
    {
        // A batch card shows the title and the first rows of a step, and the notes of a destructive step only: the warning cannot be a note. And
        // the state read when the card is made is the one before the other steps ran: it cannot say "nothing changes" either.
        $w = new CapabilityWorld();
        $w->publisher->publish($w->site());
        $publish = $this->publish($w);

        $same = $publish->preview(['site' => 'mattcch_group']);
        self::assertSame('Publish the cookie policy: visitors are asked again if it changed', $same->title);
        self::assertContains(['After', 'version 2 if the working copy has changed, else still 1'], $same->rows);
        self::assertStringContainsString('nobody is asked again', implode(' ', $same->notes), 'said as what is true at this moment, for a publication on its own');

        $w->store->translations['policy:mattcch_group']['en']['title'] = 'A new title';
        $changed = $publish->preview(['site' => 'mattcch_group']);
        self::assertSame($same->title, $changed->title, 'the same warning: an edit before it in a batch may change what is live');
        self::assertStringNotContainsString('nobody is asked again', implode(' ', $changed->notes));
        self::assertStringContainsString('Every visitor is asked for their choice again', $changed->toApprovalText(Risk::WRITE));
        self::assertSame(2, $publish->execute(['site' => 'mattcch_group'])->data['version']);
    }

    public function testAPolicyThatIsNotCompleteIsNotPublishedAndTheFieldsAreNamed(): void
    {
        $w = new CapabilityWorld();
        $w->store->translations['policy:mattcch_group']['fr']['accept'] = '';

        $problem = (string) $this->publish($w)->validate(['site' => 'mattcch_group']);
        self::assertStringContainsString('cannot be published yet: texts.fr.accept', $problem);
        self::assertStringContainsString('consent.check', $problem);

        $answer = $this->publish($w)->execute(['site' => 'mattcch_group']);
        self::assertFalse($answer->success);
        self::assertContains('texts.fr.accept', array_column($answer->data['problems'], 'path'));
        self::assertNull($w->snapshots->snapshot, 'nothing was frozen');
    }

    public function testASiteWithoutAPolicyCannotBePublished(): void
    {
        $w = new CapabilityWorld(null, false);

        self::assertStringContainsString('create it with consent.create first', (string) $this->publish($w)->validate(['site' => 'mattcch_group']));
        self::assertFalse($this->publish($w)->execute(['site' => 'mattcch_group'])->success);
    }

    // ---- consent.discard

    public function testThereIsNothingToDiscardBeforeAPublicationOrWhenNothingMoved(): void
    {
        $w = new CapabilityWorld();
        self::assertStringContainsString('Nothing was published yet', (string) $this->discard($w)->validate(['site' => 'mattcch_group']));

        $w->publisher->publish($w->site());
        self::assertStringContainsString('nothing to discard', (string) $this->discard($w)->validate(['site' => 'mattcch_group']));
    }

    public function testDiscardingGoesBackToThePublishedVersionAndSaysWhatIsLostForGood(): void
    {
        $w = new CapabilityWorld();
        $w->publisher->publish($w->site());
        $w->store->translations['policy:mattcch_group']['en']['title'] = 'Unpublished wording';
        $discard = $this->discard($w);

        self::assertNull($discard->validate(['site' => 'mattcch_group']));
        $preview = $discard->preview(['site' => 'mattcch_group']);
        self::assertSame('Back to', $preview->rows[1][0]);
        self::assertStringStartsWith('version 1, published ', $preview->rows[1][1]);
        self::assertSame(['Lost', 'texts (en): title'], $preview->rows[2], 'what is lost is named, not only said');
        self::assertStringContainsString('they are lost for good', $preview->title);
        self::assertStringContainsString('lost for good', $preview->toApprovalText(Risk::DESTRUCTIVE));

        $answer = $discard->execute(['site' => 'mattcch_group']);
        self::assertTrue($answer->success, $answer->message);
        self::assertCount(1, $w->writer->saved, 'the working copy is written back from the frozen document');
        self::assertNotSame('Unpublished wording', $w->writer->saved[0]['texts']['en']['title']);
    }
}
