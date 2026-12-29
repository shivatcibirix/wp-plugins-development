============= plugin Development Guideline For All Plugins ==================
Plugin structure should be very simple, do not create OOPS based plugin, just procedural code.
It is developer friendly, so developer can make edits.
Other Agentic AI can easily work on code, it is must.
Dont hasitate to create database table if needed.
Plugin UI/UX must be super easy for every user technical or non-technical.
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
Dont write such code which can increase server overheads, if it is neccessary ask me before doing.
Any plugin may be small or long with less or more features. As we create readme.txt file for each plugin and write everything in this file including features list, version history updates etc. but i want to create a separate file for each feature to describe that feature in details. this is not applicable for all plugins, it is only for plugin with multiple features. 


================= queries ================

how to upload plugin to wordpress plugin repository? i dont want to make publically accessible my plugins how to do this? 
currently i will upload my plugins on my repository with installable code.
how to create must use plugin
