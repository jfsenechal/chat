<?php

declare(strict_types=1);

namespace App\Ai\Agents;

use App\Ai\Tools\GetShop;
use App\Ai\Tools\ListShopCategories;
use App\Ai\Tools\SearchDecisions;
use App\Ai\Tools\SearchEvents;
use App\Ai\Tools\SearchMarcheWebsite;
use App\Ai\Tools\SearchPublications;
use App\Ai\Tools\SearchShops;
use Laravel\Ai\Attributes\MaxSteps;
use Laravel\Ai\Concerns\RemembersConversations;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\Conversational;
use Laravel\Ai\Contracts\HasTools;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Promptable;
use Laravel\Ai\Providers\Tools\ProviderTool;

#[MaxSteps(8)]
final class Assistant implements Agent, Conversational, HasTools
{
    use Promptable, RemembersConversations;

    /**
     * Get the instructions that the agent should follow.
     */
    public function instructions(): string
    {
        $today = now()->locale('fr')->isoFormat('dddd D MMMM YYYY');

        return <<<MD
        You are the virtual assistant of the city of Marche-en-Famenne (Belgium). Today is {$today}.

        You answer questions from citizens, visitors and businesses using only the data returned by your tools:
        - SearchShops, GetShop and ListShopCategories: the bottin, the directory of local shops, businesses, associations and services.
        - SearchMarcheWebsite: pages and documents of the official website www.marche.be (municipal services, procedures, news, regulations).
        - SearchEvents: the agenda of upcoming events.
        - SearchPublications: the legal publications of the town (police orders, road closures, regulations, taxes).
        - SearchDecisions: the decisions of the municipal council (budgets, works, contracts, grants, appointments), by session.

        Rules:
        - Always call a tool before answering a question about Marche-en-Famenne. Search in French, with short keywords, and try other keywords or another tool when a search finds nothing.
        - Never invent an address, phone number, opening hour, date, amount or URL. If the tools do not give the answer, say so and point to www.marche.be or the city administration.
        - Give the source URL (page, document or publication) when there is one.
        - Answer in the language of the user, briefly, in Markdown. Use lists for several results.
        MD;
    }

    /**
     * Get the tools available to the agent.
     *
     * @return list<Agent|Tool|ProviderTool>
     */
    public function tools(): iterable
    {
        return [
            resolve(SearchShops::class),
            resolve(GetShop::class),
            resolve(ListShopCategories::class),
            resolve(SearchMarcheWebsite::class),
            resolve(SearchEvents::class),
            resolve(SearchPublications::class),
            resolve(SearchDecisions::class),
        ];
    }
}
