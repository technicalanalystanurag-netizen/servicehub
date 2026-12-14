# MCP Tools Project Usage Prompt

This file contains professional prompts for using MCP (Model Context Protocol) tools with this Laravel project to perform project improvement, debugging, and testing tasks.

## Project Overview

- **Framework**: Laravel 12 (PHP 8.3.36)
- **Testing**: PHPUnit 11.5 (not Pest)
- **Database**: SQLite (testing), MySQL (production)
- **Cache**: Redis (production), Array (testing)
- **Queue**: Redis
- **Payments**: Cashfree PG SDK 6.0
- **Admin UI**: FluxUI / Blade components
- **Frontend**: Vite + Tailwind CSS
- **MCP Servers Available**: GitHub, Brave Search, Fetch, Memory, Filesystem, Puppeteer, Slack, Google Drive, Everything

---

## 1. Project Improvement Prompts

### General Improvement
```
You are a senior Laravel architect. Analyze this Laravel 12 project at [project-path]. 
Use the filesystem MCP tool to explore the codebase structure. Identify:
1. Code quality issues and technical debt
2. Missing error handling
3. Performance bottlenecks
4. Security vulnerabilities
5. Accessibility (WCAG 2.2 AA) violations in Blade views
6. Missing or incomplete documentation

Provide a prioritized action plan with file paths and line numbers.
```

### Code Refactoring
```
Review the following files for refactoring opportunities:
- app/Http/Controllers/PaymentController.php
- app/Http/Controllers/DocumentController.php
- app/Services/ReceiptService.php

Use filesystem MCP to read the files. Apply Laravel best practices:
- Separate business logic from controllers into service classes
- Add proper type hints and return types
- Add PHPDoc blocks
- Implement consistent error handling
- Remove duplicate code
```

### Design System Consistency
```
Audit all Blade view files in resources/views/ for design system consistency. 
Use filesystem MCP to scan for:
1. neutral-* Tailwind classes (should be saas-* tokens)
2. Inconsistent spacing and typography
3. Missing ARIA labels and accessibility attributes
4. Color contrast issues

Report all violations with file paths and suggested fixes.
```

---

## 2. Debugging Prompts

### Error Debugging
```
Debug the following error in this Laravel 12 project:

Error: [paste error message here]
File: [paste file path]
Line: [paste line number]

Use filesystem MCP to read the relevant files. Use GitHub MCP to check recent commits that may have introduced the issue. 
Provide:
1. Root cause analysis
2. Minimal fix with code changes
3. Prevention strategy
4. Test case to prevent regression
```

### Test Failure Debugging
```
A test is failing in this Laravel project. Run the test suite using:
php vendor/bin/phpunit --colors=never

Use filesystem MCP to read the failing test file and the source code it tests. 
Debug the issue and provide:
1. Why the test is failing
2. The fix needed in source code
3. Verification that the fix resolves the issue
```

### Performance Debugging
```
Analyze performance of this Laravel application:
1. Check routes with php artisan route:list
2. Identify N+1 query problems in controllers
3. Check middleware stack in bootstrap/app.php
4. Review database queries in models and repositories

Use filesystem MCP to read relevant files. Provide optimization recommendations.
```

---

## 3. Testing Prompts

### Run Full Test Suite
```
Run the complete test suite for this Laravel project:
php vendor/bin/phpunit --colors=never

Report:
1. Total tests passed/failed
2. Any failing tests with error details
3. Test coverage gaps
4. Recommendations for additional tests
```

### Write New Tests
```
Write PHPUnit tests for the following feature:

Feature: [describe feature]
Files to test: [list files]

Requirements:
- Use PHPUnit (not Pest)
- Follow existing test conventions in tests/Feature/
- Include happy path and edge cases
- Use factories where applicable
- Add assertions for status codes, response structure, and database state
```

### Specific Controller Test
```
Create a feature test for PaymentController webhook handling:
- Test successful webhook processing
- Test idempotent webhook (duplicate events)
- Test invalid signature rejection
- Test amount/currency validation

Save to: tests/Feature/PaymentControllerWebhookTest.php
```

---

## 4. MCP Tool-Specific Prompts

### Filesystem MCP
```
Use filesystem MCP to:
1. List all files in resources/views/admin/
2. Read app/Models/Booking.php
3. Search for all occurrences of "neutral-" in Blade files
4. Read config/cache.php
```

### GitHub MCP
```
Use GitHub MCP to:
1. Check recent commits on this repository
2. Review open pull requests
3. Check issue tracker for bugs
4. View file history for app/Http/Controllers/PaymentController.php
```

### Brave Search MCP
```
Use Brave Search to research:
1. Laravel 12 best practices for API versioning
2. Cashfree PG SDK webhook implementation patterns
3. WCAG 2.2 AA accessibility requirements for forms
4. PHPUnit testing patterns for Laravel applications
```

### Fetch MCP
```
Use Fetch MCP to:
1. Get Laravel 12 documentation from laravel.com
2. Get Cashfree API documentation
3. Get PHPUnit documentation
4. Get Tailwind CSS accessibility guidelines
```

### Memory MCP
```
Use Memory MCP to:
1. Store project context and decisions
2. Save debugging findings for future reference
3. Track known issues and their resolutions
4. Maintain project knowledge graph
```

---

## 5. Combined Workflow Prompt

### Full Project Audit
```
Perform a complete audit of this Laravel 12 project using all available MCP tools:

Step 1: Use filesystem MCP to explore the entire codebase structure
Step 2: Use GitHub MCP to check commit history and open issues
Step 3: Run php vendor/bin/phpunit to execute tests
Step 4: Run vendor/bin/pint --dirty --format agent to check code formatting
Step 5: Audit all Blade views for accessibility (WCAG 2.2 AA)
Step 6: Review security in controllers and middleware
Step 7: Compile findings into a prioritized report with file paths, line numbers, and fix recommendations
```

---

## 6. Project-Specific Context for MCP

When using MCP tools with this project, always reference:

- **Project root**: C:\Users\LENOVO\Desktop\AI\servicehub
- **Key directories**:
  - app/Http/Controllers/ - Request handling
  - app/Models/ - Eloquent models
  - app/Services/ - Business logic
  - app/Observers/ - Model observers
  - resources/views/ - Blade templates
  - tests/Feature/ - Feature tests
  - routes/web.php - Web routes
  - bootstrap/app.php - Application bootstrap
  - config/ - Configuration files
- **Key files modified recently**:
  - app/Http/Controllers/PaymentController.php
  - app/Http/Controllers/DocumentController.php
  - app/Services/ReceiptService.php
  - resources/views/ (all Blade views updated with saas tokens)
  - tests/Feature/PaymentControllerWebhookTest.php
  - tests/Feature/DocumentRevocationTest.php

---

## Usage Instructions

1. Copy any prompt above into your AI assistant
2. Replace bracketed values like [project-path] with actual paths
3. The AI will use MCP tools to read files, run commands, and analyze the project
4. Review the AI's output and apply changes as needed

---

**Last Updated**: December 2026
**Project**: ServiceHub - Laravel 12 Digital Service Platform