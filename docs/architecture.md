# Architecture

CertiBot mixes two styles on purpose.

| Bounded context | Style | Notes |
| --- | --- | --- |
| `Ingestion` | Strict hexagonal | Git sync, Markdown/RST chunking, content-hash diffing |
| `Content` | Strict hexagonal | Blueprints, concept graph, LLM generation + critic, question lifecycle |
| `Learning` | Strict hexagonal | FSRS-5 mastery, Learn Mode planner, weighted exam simulator |
| `Billing` | Strict hexagonal | Entitlements, LemonSqueezy webhook, access checks |
| `Shared` | Kernel | `Clock`, `IdGenerator`, `MessageBus`, `DocChunksChanged` event |
| Account (`Controller`, `Security`, `Document\User`, `Form`, `Service`) | Standard Symfony MVC | Not wrapped in ports |
| `Core`, `Technology`, `Command\*` (Panther scraper) | Legacy | **Deprecated**, still used by the quiz UI |

## Layers and rules (enforced by Deptrac)

```
src/<Context>/Domain/          pure PHP; no Symfony / Doctrine imports
src/<Context>/Application/     use cases, ports (interfaces), messages; no framework
src/<Context>/Application/Api/ the only surface other contexts may use
src/<Context>/Infrastructure/  adapters: Doctrine, Git CLI, OpenAI, Console, ACL
```

- Domain depends on Domain (and `Shared\Domain`).
- Application depends on Application + Domain (and `Shared`).
- Infrastructure may use its own Application/Domain, `Shared` and vendors.
- Cross-context calls go through the other context's `Application\Api` interfaces, consumed by ACL adapters in
  `Infrastructure/Acl` (e.g. `Learning` reads blueprints and published questions from `Content`, and entitlements from `Billing`).

```
vendor/bin/deptrac analyse     # boundaries
vendor/bin/phpstan analyse     # level 8 on the hexagonal contexts
vendor/bin/phpunit
```

Deptrac and PHPStan run in `.github/workflows/php.yml`.

## Persistence without mappers

Domain classes are plain PHP. Doctrine MongoDB ODM metadata lives in XML files next to the adapters
(`src/<Context>/Infrastructure/Persistence/Mapping/<Class>.mongodb.xml`, registered in `config/packages/doctrine_mongodb.yaml`).
Value-object lists (question versions, critique, exam domains) are stored through custom ODM types in
`Content/Infrastructure/Persistence/Type`. Check with `bin/console doctrine:mongodb:mapping:info`.

## Pipeline

```
ingestion:sync <source>|--all
   Git shallow/sparse clone or fetch -> chunk (md/rst) -> DocChunk{source_repo, commit_sha, file_path,
   section_anchor, content_hash, canonical_url, license_spdx} -> diff by content_hash
   -> DocChunksChanged event (published before writes: at-least-once, consumers are idempotent)

content:blueprint:import <file>    CertificationTrack -> BlueprintVersion -> ExamDomain(%) -> ExamObjective -> ConceptNode
content:pipeline:start <blueprint> map objectives to chunks -> generate (strict JSON schema) -> critique
content:question list|approve|reject|publish|regenerate
```

Question lifecycle: `DRAFT -> AI_VERIFIED -> HUMAN_APPROVED -> PUBLISHED -> STALE`. Only `PUBLISHED` is exposed to learners.
`DocChunksChanged` marks every active question citing a changed or removed chunk `STALE`; `regenerate` adds a new immutable
`QuestionVersion` from the fresh docs and restarts the quality gate.

Pipeline messages and `DocChunksChanged` are routed to the `async` transport in `config/packages/messenger.yaml`.
With the default `MESSENGER_TRANSPORT_DSN=sync://` they run inline; set a real DSN and run `messenger:consume async` in production.

### Blueprint file (YAML or JSON)

```yaml
track: { code: KCNA, name: Kubernetes and Cloud Native Associate, sources: [kubernetes] }
version: "2026-01"
durationMinutes: 90
passThresholdPercent: 75
questionCount: 60
domains:
  - id: orchestration
    name: Container Orchestration
    weightPercent: 100          # all domain weights must sum to 100
    objectives:
      - id: pods
        title: Understand Pods
        searchTerms: [pod, lifecycle]
        concepts:
          - { id: pod, name: Pod }
          - { id: pod-lifecycle, name: Pod lifecycle, prerequisites: [pod] }   # must exist and be acyclic
```

Re-importing the same `track@version` keeps the objective-to-chunk mappings already computed.

## Documentation sources and licenses

Sources are configuration (`config/services/ingestion_sources.yaml`), served by one generic Git adapter
(Rule of Two: a dedicated adapter per vendor is added only when a source needs behaviour the generic one lacks).
`License::assertIngestable()` refuses ShareAlike and unknown licenses. Licenses come from the product brief:
**have a human re-verify each one before enabling a source** (docs and code licenses can differ). Chunks keep
their `attribution` and `license_spdx`. Sources whose format has no chunker yet (AsciiDoc, DocBook, HTML) are listed
with `enabled: false`.

Docs are untrusted input: the generator sees them as `<doc>` data, must cite exact chunk ids (questions citing
chunks that were not provided are dropped), and a critic verdict listing any issue can never pass.

## Not done yet

- Symfony UX learner frontend and the FSRS UI (the Learning services exist; there is no controller/template).
- Paddle adapter (only LemonSqueezy is implemented behind the `Billing` ports).
- `certibot-core` / `certibot-app` repository split (`Ingestion` is laid out for extraction).
- AsciiDoc/DocBook/HTML chunkers and Azure `[!INCLUDE]` resolution.
- Exam review of historical question versions (readers return the currently published version).
- Webhooks: if a catch-all `access_control` is added, allow `^/webhooks/` publicly.
