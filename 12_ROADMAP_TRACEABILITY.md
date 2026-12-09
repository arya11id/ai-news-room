# Roadmap, Backlog & Traceability

## Phases

| Phase | Goal | Dependency | Exit |
|---|---|---|---|
| P0 | audit VPS, inventory source, threat model, OS compatibility, backups | none | audit report, acceptance and rollback plan |
| P1 | Laravel 13/React/Tailwind/PG/queue + auth/RBAC | P0 | login, CI test, migration, permission matrix |
| P2 | F05 RSS Auto-Detect/Mapping + feed services + Radar skeleton | P1 | AC05A–C + run fixtures |
| P3 | fresh 9Router/Hermes 5 roles + skills + Brain + Laya/Humanizer | P1,P2 | AC06, AC15, AC19–21 |
| P4 | news analysis → creative → QA → render JPG5 → queue review | P2,P3 | AC07A–D, AC14, AC23, AC24 |
| P5 | multi account social connectors + post approval/target/cal | P4 | AC01, AC07E, AC09, AC22 |
| P6 | analytics, learning, experiments, monitoring | P5 | AC10, AC17, AC18 |
| P7 | enhanced template/media/agent assistant & optimization | P4/P6 | AC12, AC13, AC16 |

## Traceability 18 features → process/data/API/test

| Feature | Process | Key data | Example API | Tests |
|---|---|---|---|---|
| F01 Social Account | BP-04 | social_accounts, oauth_credentials | OAuth settings | AC01 |
| F02 Automation | BP-02 | automation_settings, workflow_runs | settings | AC02 |
| F03 Brand | BP-03 | brand_profiles, template_versions | brands | AC03 |
| F04 Team | all | users, permissions, audit_logs | team | AC04 |
| F05 Sources | BP-01/02 | news_sources, source_fetch_logs | news-sources/test | AC05A–C |
| F06 Brain | BP-02 | brain_releases, agent_runs | brain/releases | AC06 |
| F07 Review | BP-03/04 | revisions, slides, approvals, targets | content/{id} | AC07A–E,AC23 |
| F08 Dashboard | all | workflow_events, agent_runs | dashboard/activity | AC08 |
| F09 Calendar | BP-04 | publish_targets | calendar | AC09 |
| F10 Analytics | BP-05 | snapshots | analytics/overview | AC10 |
| F11 Radar | BP-02 | topic_clusters, candidates | radar | AC11 |
| F12 Templates | BP-03 | template_versions, render_assets | templates | AC12 |
| F13 Media | BP-03 | media_assets, media_licenses | media | AC13 |
| F14 QA Gate | BP-03/04 | fact_claims, quality_gate_runs | quality-gate | AC14 |
| F15 Agent Control | BP-02 | agent_definitions, agent_runs | agents | AC15,AC19 |
| F16 AI Assistant | BP-03 | content_revisions | content/rewrite | AC16 |
| F17 Learning | BP-05 | experiments, learning_recommendations | learning | AC17 |
| F18 Health | all | health_checks, cost_records | health | AC18 |

## Codex work protocol

One vertical slice at a time. First inspect existing files (do not overwrite without audit), note decisions/assumptions, implement migration+policy+service+UI+tests+runbook, show diff, run lint/build/test, record traceability and next step. Never use a real social account in unattended test.
