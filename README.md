# AI Landing Builder Wizard

Automates theme setups, structural data prompting pipelines, and converts clean external AI code directly into standard Gutenberg blocks on fresh instances.

## Installation Instructions

1. Compress the plugin directory files as `ai-landing-builder.zip`.
2. Navigate to **Plugins -> Add New -> Upload Plugin** inside the target WordPress installation dashboard.
3. Choose the zip file and click **Install Now**, then **Activate**.
4. You will be automatically redirected to the setup wizard.

## Build Requirements

To assemble the production application bundle for the admin screen wizard tracking interfaces, compile the source files in `admin/react-wizard` using your preferred bundler (such as webpack or `@wordpress/scripts`) to export a unified code bundle output:

```bash
cd admin/react-wizard
npm install
npm run build