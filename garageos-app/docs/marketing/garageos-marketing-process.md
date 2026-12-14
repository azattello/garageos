# GarageOS marketing process

## Purpose

Run evidence-led marketing research and experiments separately from product delivery. Do not publish claims about product capabilities, customer outcomes, integrations, or pricing until they are verified against the application or a reliable research source.

## Working sequence

1. **Product truth** — inspect the current application, plan catalog, server-side feature gates, and responsive screens. Record claims as verified, unverified, or unavailable.
2. **Customer research** — interview owners and staff at independent auto-service businesses. Record roles, current workflows, pains, buying triggers, objections, and verbatim quotes with consent. Do not treat assumptions as findings.
3. **Market and competitor research** — compare dated public evidence: product pages, pricing, onboarding, supported workflows, and reviews. Link each finding to its source and distinguish observation from inference.
4. **Positioning** — identify the target segment, costly problem, differentiated approach, proof, and alternatives. Validate the proposed positioning with customer interviews before using it as a claim.
5. **Offer and pricing** — use the live plan catalog as the source of truth. Model willingness-to-pay and conversion evidence; do not silently change existing subscription prices or promise unimplemented features.
6. **Messaging and page changes** — write the message hierarchy and CTA against verified product proof. Keep landing page tests isolated from billing, access control, and production data.
7. **Experiment** — state one hypothesis, audience, control, variant, primary metric, guardrail metrics, sample-size rationale, and stop condition before launch. Avoid declaring a winner from anecdotal traffic.
8. **Review and learn** — report results, confidence/limitations, sources, decision, and follow-up. Update the product-truth register and preserve failed experiments.

## Evidence register

Maintain a lightweight table for each campaign:

| Claim or hypothesis | Evidence/source and date | Status | Owner | Next verification |
|---|---|---|---|---|
| Example: “orders can be tracked by workflow stage” | App route and current order board | Verified in product | Product | Recheck after workflow changes |

Use the installed `customer-research`, `competitor-profiling`, `product-marketing`, `pricing`, `copywriting`, and `cro` skills as method guides. Skills help structure research; they are not evidence and do not replace customer interviews or product verification.

## Operating guardrails

- Research only public competitor information and consented customer input; never collect credentials or private customer records.
- Keep synthetic demo data separate from real tenant data.
- Review plan prices and feature gates directly from the catalog before publishing pricing copy.
- Measure qualified demo starts, demo-to-registration conversion, and signup completion alongside page engagement; do not optimize clicks alone.
- Require product and support review for claims that affect billing, data isolation, security, or customer expectations.
