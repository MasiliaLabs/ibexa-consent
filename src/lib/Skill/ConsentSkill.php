<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Skill;

use Masilia\Contracts\IbexaAi\Os\Skill;

/**
 * How the cookie policy of a site is handled here, told to the assistant: the order of the capabilities, what is never invented and what is
 * asked before it is done.
 *
 * @internal
 */
final readonly class ConsentSkill implements Skill
{
    public function name(): string
    {
        return 'Cookie consent of the sites';
    }

    public function instructions(): string
    {
        return <<<'PROMPT'
            Each site of the registry has one cookie policy: the banner and the panel its visitors see, the categories (necessary, preferences, analytics, marketing…), the services that only run once a visitor accepted their category (Google Analytics, Matomo…) and the cookies. An editor works on a working copy; visitors keep seeing the published version until it is published.

            ## Capabilities
            - `consent.sites`: the sites whose policy the user may see, and where each stands (has a policy, published, changes not published yet). Start here when the user does not name a site.
            - `consent.describe(site)`: the working copy: texts by language, categories, services, cookies, style. Read it before you change it and use the identifiers it gives.
            - `consent.catalogue`: the services that can be added, the settings each needs (an id of measure, a script address) and whether it can be added several times.
            - `consent.create(site)`: the default policy (a draft), only for a site that has none.
            - `consent.edit(site, operations)`: changes the working copy with a list of operations (`set_text`, `set_style`, `set_policy`, `add_category`, `add_service`, `add_cookie`…; the definition lists them all). A whole policy goes in ONE call. Nothing is live until it is published.
            - `consent.check(site)`: whether the policy can be published, and which field stops it.
            - `consent.publish(site)`: puts the working copy live for every visitor.
            - `consent.discard(site)`: gives up the changes made since the latest publication, for good.
            - `consent.stats(site, days?)`: how visitors answered the banner (aggregated counts, no visitor).

            ## Rules
            1. The order is `consent.sites` → `consent.describe` → (`consent.create`) → `consent.edit` → `consent.check` → `consent.publish`. To make a policy from nothing, put `consent.create`, `consent.edit` and, when the user asked to go live, `consent.publish` in ONE `propose_changes`, so the user approves once.
            2. Never invent an id of measure, a site id or a script address. A service whose settings are missing is refused: ask the user for them, or leave the service out and say so.
            3. Write the texts in EVERY language of the site (`languages` in `consent.describe`) before publishing: a visitor who speaks a language without texts would get another one. A category you add (`add_category`) is named in one language only: name it in each other language of the site with `set_category_text` in the same call. Say the same thing in each language, plainly: what is kept, why, and that the visitor chooses. The wording of a privacy policy is the client's to approve: you write the banner, you do not give legal advice.
            4. Keep `emphasis` at `equal` (accepting and refusing look the same) unless the user asks for another.
            5. The category `necessary` is always on and cannot be removed: put in it only what the site cannot work without. A service goes in `analytics`, `preferences` or `marketing`, never in `necessary`; a cookie is declared with the category it belongs to.
            6. Publishing asks every visitor for their choice again when something changed. Tell the user before you publish, and do not publish when they only asked to write or change the policy. Run `consent.check` first and report what is missing instead of publishing.
            7. `consent.discard` loses the unpublished changes for good: ask the user to confirm what is lost.
            8. Say which site you worked on, by name. You can only see and change the sites the roles of the user allow: a refusal about a site is not something to work around.
            PROMPT;
    }
}
