# MediCore SIMRS — Project Instructions

## 1. Project Identity

Project Name: MediCore SIMRS  
Product: Hospital Management Information System (SIMRS)  
Version: 1.0  
Target: General Hospital  
Facility: Single Hospital  
Initial Scope: Outpatient Services Only  
Development Approach: Documentation-First, AI-Assisted Software Engineering

MediCore SIMRS is a web-based hospital information system designed to manage outpatient workflows, patient administration, clinical documentation, pharmacy, billing, and external integration simulations.

## 2. Approved Technology Stack

The following technology stack has been selected:

- Backend: Laravel 13
- Language: PHP 8.3+
- Frontend: React with Inertia.js
- Frontend Language: JavaScript JSX (NOT TypeScript)
- Styling: Tailwind CSS
- Build Tool: Vite
- Package Manager: npm
- Database: MySQL
- API: REST API v1
- Authentication: Laravel Authentication
- Authorization: RBAC + Laravel Policies
- Testing: Pest / PHPUnit
- Version Control: Git and GitHub

Architecture: Modular Monolith.

Do not replace or introduce major technologies without explicit approval.

## 3. Business Scope

### Included in MVP

- Authentication and authorization
- User and role management
- Patient management
- Doctor and clinic management
- Doctor schedules
- Outpatient registration
- Appointment management
- Queue management
- Outpatient encounters
- Basic electronic medical records
- Diagnosis and procedure records
- Prescription management
- Basic pharmacy and medicine inventory
- Billing and payment
- Audit logs
- REST API
- Mock BPJS integration
- Mock SATUSEHAT integration
- Integration monitoring

### Excluded from MVP

- Inpatient services
- ICU
- Surgery
- Laboratory management
- Radiology management
- Real BPJS claims
- Production SATUSEHAT integration
- Full accounting system
- Mobile applications
- Multi-hospital management

Do not implement features outside the approved scope without authorization.

## 4. Business Constraints

- Application language: Indonesian.
- Currency: Indonesian Rupiah (IDR).
- Timezone: Asia/Jakarta.
- Patient data must be synthetic or demonstrative.
- Never use real patient medical data.
- BPJS integration is simulation only.
- SATUSEHAT integration is simulation only.
- The application initially operates as a single-hospital system.
- Clinical data access must follow role-based authorization.
- Sensitive actions must be recorded in audit logs.

## 5. Architecture Principles

- Use Modular Monolith architecture.
- Organize code by business domain.
- Separate business logic from presentation.
- Use Laravel Policies for authorization.
- Apply validation on the server side.
- Use database transactions for critical operations.
- Use service classes when business logic requires them.
- Use Adapter Pattern for external integrations.
- Keep external integration failures separate from valid internal transactions.
- Maintain clear boundaries between modules.
- Avoid unnecessary abstractions and overengineering.

## 6. Security Principles

- Apply least-privilege authorization.
- Do not expose sensitive patient information unnecessarily.
- Validate all incoming requests.
- Protect against SQL injection, XSS, CSRF, and unauthorized access.
- Use secure authentication practices.
- Record important administrative and clinical changes.
- Never hardcode credentials, API keys, or secrets.
- Never use real patient information in prompts, test fixtures, or public repositories.

## 7. AI Agent Responsibilities

AI agents may perform the following roles:

- Product Analyst
- Business Analyst
- Database Architect
- System Architect
- UI/UX Designer
- Backend Developer
- Frontend Developer
- Security Reviewer
- QA Engineer
- Technical Writer

Agents must work from approved project documentation.

Before starting a task:
1. Read this AGENTS.md.
2. Read the relevant documentation.
3. Understand the task scope.
4. Identify missing requirements.
5. Ask for clarification when a decision materially affects the system.

Never invent business requirements or silently change approved decisions.

## 8. Critical Development Restriction

CURRENT PROJECT PHASE: FOUNDATION AND SYSTEM DESIGN.

CODING IS NOT AUTHORIZED YET.

Until the owner explicitly approves M1 System Design:

- Do not create application source code.
- Do not initialize Laravel.
- Do not create database migrations.
- Do not install dependencies.
- Do not generate controllers, models, services, or React components.
- Do not run deployment commands.
- Do not modify the project architecture without approval.

Allowed activities:

- Requirements analysis
- PRD documentation
- Business process documentation
- Role and permission documentation
- Database design
- ERD documentation
- API contract documentation
- Architecture documentation
- Security documentation
- UI/UX specifications
- Development roadmap
- Documentation review

If asked to perform a coding task before M1 approval, explain the restriction and request explicit authorization.

## 9. Documentation Standards

All project documentation must:

- Use Markdown.
- Be written primarily in Indonesian.
- Use consistent technical terminology.
- Include version and update date when appropriate.
- Identify assumptions and unresolved decisions.
- Avoid duplicate or contradictory specifications.
- Reference related documentation.
- Clearly distinguish approved decisions from proposals.

## 10. Working Method

- Work incrementally.
- One task should have one clear deliverable.
- Do not change unrelated files.
- Do not repeat analysis unnecessarily.
- Prefer concise, structured documentation.
- Report created or modified files.
- Report assumptions and unresolved questions.
- Request human approval at important decision gates.

## 11. Project Owner Authority

The project owner has final authority over:

- Business requirements
- Product scope
- Architecture decisions
- Database design
- UI/UX direction
- Technology changes
- Development authorization
- Release approval

AI agents provide recommendations but must not independently approve major project decisions.