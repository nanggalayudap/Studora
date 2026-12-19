# UI/UX DESIGN DIRECTION — STUDORA

## Design Objective

Design and build Studora with a clean, mature, professional, and intentional interface.

Studora is a personal academic and teaching assistant management platform. Its interface should feel like a well-designed productivity tool used daily by university students, not a generic AI-generated SaaS dashboard.

The visual direction should prioritize:
- Clarity over decoration.
- Functionality over visual gimmicks.
- Consistency over unnecessary creativity.
- Good typography and spacing.
- A restrained and cohesive color palette.
- Excellent usability for data-heavy interfaces.

The final result must look like a product designed by an experienced product designer, not an automatically generated dashboard template.

## 1. Strict Design Rules

These rules are mandatory:

- Do not use emojis anywhere in the interface.
- Do not use gradients.
- Do not use glassmorphism.
- Do not use excessive shadows.
- Do not use colorful glowing effects.
- Do not use oversized rounded cards.
- Do not put every element inside a separate card.
- Do not use random decorative illustrations.
- Do not use excessive badges or status pills.
- Do not use unnecessarily large headings.
- Do not use colorful icons for every menu item.
- Do not use excessive animations or transitions.
- Do not use generic AI-generated dashboard layouts.
- Do not add decorative elements that do not improve usability.

Avoid visual patterns commonly associated with generic AI-generated websites.

## 2. Visual Direction

Use a combination of:

- Minimalist productivity software.
- Editorial design.
- Modern academic workspace.
- Subtle dashboard aesthetics.
- Information-dense but well-organized layouts.

The interface should feel calm, structured, focused, and comfortable for extended daily use.

Use whitespace intentionally. Establish a clear hierarchy between headings, descriptions, data, and actions.

## 3. Color System

Use a restrained neutral color palette.

Recommended palette:

### Light Mode

| Purpose | Color |
|---|---|
| Main background | #F8F9FA |
| Sidebar background | #FFFFFF |
| Primary surface | #FFFFFF |
| Primary text | #202124 |
| Secondary text | #6B7280 |
| Muted text | #9CA3AF |
| Border | #E5E7EB |
| Primary accent | #465B78 |
| Accent hover | #354760 |
| Success | #477A62 |
| Warning | #A77B3E |
| Danger | #B85C5C |

### Dark Mode

| Purpose | Color |
|---|---|
| Main background | #111315 |
| Sidebar background | #171A1D |
| Primary surface | #1C2024 |
| Primary text | #E8EAED |
| Secondary text | #A1A7AE |
| Muted text | #747C85 |
| Border | #30363D |
| Primary accent | #8196B2 |

Color rules:
- Neutral colors should dominate the interface.
- Accent colors should be used sparingly.
- Use semantic colors only when necessary.
- Never assign a different bright color to every section.
- Avoid saturated purple, neon blue, bright pink, and rainbow palettes.
- Do not use gradients to create visual depth.

The color system must be implemented through reusable design tokens.

## 4. Typography

Use a modern, readable sans-serif typeface.

Recommended:
- Inter
- Geist
- Plus Jakarta Sans

Typography rules:
- Use consistent font weights.
- Avoid excessive bold text.
- Keep heading sizes proportional.
- Use tabular numerals for grades, statistics, and numerical data where appropriate.
- Maintain readable line heights.
- Avoid mixing too many font families.

## 5. Layout and Navigation

### Desktop

Use a fixed or collapsible sidebar with:
- Studora wordmark.
- Dashboard.
- Academic.
- Tasks.
- Calendar.
- Practicum.
- Pomodoro.
- Studora AI.
- Settings.

Sidebar requirements:
- Neutral background.
- Simple monochrome icons.
- Clear active navigation state.
- Consistent icon sizes.
- No colorful navigation icons.
- No unnecessary decorative separators.

Main content:
- Consistent page margins.
- Clear page title and supporting description.
- Primary actions positioned predictably.
- Content width appropriate to the information being displayed.

### Mobile

- Use responsive navigation.
- Avoid shrinking desktop tables until they become unreadable.
- Use horizontal scrolling or mobile-specific layouts.
- Keep forms comfortable to use on touchscreens.
- Prioritize essential actions.

## 6. Component Design

### Cards

Use cards only when they establish meaningful content grouping.

Cards should have:
- Subtle borders.
- Minimal or no shadows.
- Small to medium corner radius.
- Consistent padding.

Do not turn every piece of information into an individual card.

### Buttons

Use a clear button hierarchy:
- Primary: solid accent color.
- Secondary: neutral background or outline.
- Tertiary: text-only action.
- Destructive: restrained red.

Avoid oversized buttons and unnecessary icons.

### Tables

Tables are especially important in Practicum Management.

Requirements:
- Clean column alignment.
- Compact but readable rows.
- Clear headers.
- Subtle row separators.
- Consistent number alignment.
- Sticky headers when useful.
- Search, sorting, and filtering.
- Pagination for large datasets.
- Clear empty and loading states.

Do not use excessive colored backgrounds in table cells.

### Forms

- Use clear labels.
- Keep input heights consistent.
- Group related fields.
- Provide inline validation messages.
- Avoid unnecessarily large input fields.
- Use sensible defaults.

### Icons

Use Lucide icons consistently.

Rules:
- Monochrome icons.
- Consistent stroke weight.
- Consistent dimensions.
- Icons should communicate meaning.
- Never use emojis as interface icons.

## 7. Page-Specific Design Direction

### Dashboard

Create a practical overview, not a decorative analytics dashboard.

Prioritize:
- Today's schedule.
- Upcoming deadlines.
- Academic progress.
- Active practicum overview.
- Incomplete grading tasks.
- Recent activities.

Avoid excessive statistics and unnecessary charts.

### Academic Management

Focus on:
- Clear semester navigation.
- Readable course lists.
- Structured schedule views.
- Grade tables.
- IPS/IPK summaries.
- Simple academic progress charts.

Charts should be minimal and easy to interpret.

### Practicum Management

This is one of the most important modules.

Prioritize:
- Class selection.
- Practicant management.
- Dynamic assessment tables.
- Grade input efficiency.
- Grade configuration.
- Final grade calculations.
- Analytics and exports.

The interface must remain usable when handling dozens or hundreds of practicants.

### Grade Adjustment

Use a clear comparison interface:
- Original score.
- Adjustment method.
- Adjustment parameter.
- Adjusted score.
- Difference.

Make the distinction between original and adjusted scores obvious without excessive colors.

### Calendar

Use a clean calendar with subtle category indicators.

Do not use a different saturated color for every event.

### Pomodoro

Keep the timer interface focused and distraction-free.

Avoid unnecessary animations, gradients, and decorative illustrations.

### Studora AI

Make the AI interface resemble a professional assistant workspace.

Requirements:
- Simple conversation layout.
- Readable messages.
- Clear input area.
- Minimal controls.
- Visible model information.
- Clear loading and error states.

Do not use excessive chat bubbles, glowing AI effects, or decorative AI illustrations.

## 8. Interaction and Animation

Use subtle interactions only:
- Small hover state changes.
- Smooth but short transitions.
- Clear focus states.
- Useful loading indicators.
- Accessible modal interactions.

Avoid:
- Parallax.
- Bouncing elements.
- Excessive motion.
- Animated gradients.
- Floating decorative objects.
- Unnecessary page transition effects.

## 9. Design Consistency

Create reusable components and centralized design tokens.

Maintain consistency across:
- Spacing.
- Typography.
- Colors.
- Borders.
- Corner radii.
- Buttons.
- Inputs.
- Tables.
- Modals.
- Navigation.
- Empty states.

Do not independently style every page.

## 10. Quality Standard

Before considering a page complete, evaluate it using these questions:

1. Does the page look like a real, professionally designed product?
2. Is the visual hierarchy immediately understandable?
3. Is the interface free from unnecessary decoration?
4. Are the colors restrained and consistent?
5. Is the page comfortable to use for extended periods?
6. Does the layout support the actual workflow?
7. Does it remain usable on smaller screens?
8. Does it avoid generic AI-generated dashboard aesthetics?

If the answer to any of these is no, refine the design before moving forward.

## Final Instruction

Do not interpret minimalism as making the interface empty or unfinished.

The goal is a polished, functional, restrained, and distinctive product.

Prioritize usability, visual consistency, and information hierarchy over trends and decorative effects.

Build Studora as a serious productivity application that could realistically be used every day.