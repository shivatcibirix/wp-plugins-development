============= plugin Development Guideline For All Plugins ==================
Plugin structure should be very simple, do not create OOPS based plugin, just procedural code.
It is developer friendly, so developer can make edits.
It should be ready to upload on wordpress plugin repository, but it should not be publically accessible, so we can use private repository for this.
It must pass all security parameters.
Readme.txt file or plugin tutorial should be visible in admin (last item in plugin menu)
css/js/media may be different for admin and public use, so write these like mentioned below
├── admin/
│   ├── css/
│   └── js/
│
├── public/
│   ├── css/
│   └── js/
do not write huge code in one file, try to break them in chunks.
hide notice from other plugins.
follow all wordpress coding standard with security, sanitization everything.

Wordpress doesn't read .env files.
We have 50 plus websites some site uses custom forms, some site uses gravity forms.
We will create a wordpress plugin (Sensei CRM Connector) which will save following important data.
# CRM OAuth settings
CRM_CLIENT_ID=your-client-id
CRM_CLIENT_SECRET=your-client-secret : - Encrypted before saving and never shown again. The box shows "Saved ••••"; will do it if neccessary.
CRM_TOKEN_URL=https://crm.example.com/oauth/token
CRM_API_URL=https://crm.example.com/api/leads

================= queries ================

how to upload plugin to wordpress plugin repository? i dont want to make publically accessible my plugins how to do this?


=================== plugin 1 - Sensei CRM Connector ================
Create a wordpress plugin "Sensei CRM Connector". which will save following fields in admin.
CRM CLIENT ID
CRM CLIENT SECRET
CRM TOKEN URL
CRM API URL
CRM Scope : optional field
Test Connection button - Requests a token and shows success or the CRM's error
Client Secret - Encrypted before saving and never shown again. The box shows "Saved ••••"; leave it empty to keep the current secret. Encrypt it if it very much neccessary, i dont want to encrypt this, just save as plain, if we encrypt it using wp-config salt and salt may change, it will stop working. Do not encrypt right now, we will discuss it later.
This plugin will save the access token recieved from CRM. 

========================= plugin 2 - Form Leads ================
I want to create a wordpress plugin for forms, below i mentioned the features, referneces and other detail required. plugin name will be "WP Form Wizard"
1. Reference - I have already installed a plugin named "Fluent Forms", i like most features of this plugin, design is very good and showing data is also good. 
2. Admin create as many as forms. custom tables will be created for this.
3. Just create single screen or single feature one by one, dont create a plguin at once.
4. most important feature of this plugin is, forms will be submitted using ajax, there will no client side validation, will use only server side validation.
5. in future it may possible to add more languages, so please create it as multi-lingual.
6. Sometimes we need mutliple small javascript functions for tracking, so please create an option to add custom javascript code for each form.
7. Each form have some hidden fields for utm data and utm url.

form header - heading and content, every form has its own heading and content, so admin can create multiple forms with different heading and content.

Plugin structure should be very simple, do not create OOPS based plugin. just procedural code.
It is developer friendly, so developer can make edits.
Right now just create an skeleton of the plugin.
Suggest me the best table structure of this plugin also.

Form Security - 
Honeypot field should be added in the form, so that spam bots can be avoided.
ReCAPTCHA v3 should be added in the form, so that spam bots can be avoided.
Turnsite should be added in the form, so that spam bots can be avoided.

SMTP integration

each form 
may have their own tracking code, so create a field for custom javascript code for each form.
may have different email template and different email recipients, so create a field for email template and email recipients for each form. multiple email recipients, and autoresponder email. 

Email Template - Admin can create different email templates for each form, so that when a form is submitted, the email template will be used to send the email. Admin can create multiple email templates and can select which template to use for each form.


