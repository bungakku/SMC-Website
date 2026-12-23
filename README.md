<p align="center">
  <img src="https://raw.githubusercontent.com/bungakku/BungAku-Theme/master/.github/bungaku-logo.png" alt="BungAku - Build, Manage, Grow" width="600">
</p>

# SMC Website

**Official Website of St. Mary's Cathedral Higher Secondary School, Lerie–Kohima**

A modern, responsive and content-managed website developed for St. Mary's Cathedral Higher Secondary School (SMC). The project aims to provide an accessible online platform for school information, academics, announcements, events, media and examination results.

## Project Overview

SMC Website is a standalone website built with PHP and MySQL, featuring a custom-built Content Management System (CMS). It enables authorised school administrators and staff to manage website content without requiring technical knowledge or direct code modifications.

The website is designed to be lightweight, responsive, secure, accessible and easy to maintain.

## Core Features

- **Homepage:** School introduction, banners, announcements and important updates.
- **Pages & Navigation:** Manage website pages, menus and page content.
- **News & Events:** Publish news, notices, announcements and upcoming events.
- **Photo Gallery:** Organise and display school photographs and albums.
- **Media:** Manage images, documents and embedded video content.
- **Academic Information:** Publish academic details, facilities and admission information.
- **Examination Results:** Manage, publish and search examination results.
- **Document Management:** Upload and provide access to important school documents.
- **Administration:** Secure dashboard for managing website content, users and settings.
- **Appearance Settings:** Customise website branding, colours, typography and other visual elements.
- **Backup & Maintenance:** Database backups, system checks and administrative tools.

## Technology Stack

- **Backend:** PHP 8.1+
- **Database:** MySQL / MariaDB
- **Frontend:** HTML5, CSS3 and JavaScript
- **Database Access:** PHP PDO
- **Rich Text Editor:** TinyMCE
- **Web Server:** Apache / LiteSpeed

The project uses a standalone architecture and does not depend on WordPress, Composer, Node.js or a frontend build system.

## Project Structure

```text
SMC-Website/
├── index.php
├── app/
│   ├── admin/
│   ├── lib/
│   ├── views/
│   ├── bootstrap.php
│   ├── controllers.php
│   └── routes.php
├── assets/
│   ├── css/
│   ├── js/
│   ├── img/
│   ├── fonts/
│   └── vendor/
├── docs/
├── install/
├── storage/
├── uploads/
├── .htaccess
├── cron-backup.php
└── README.md
```

## Documentation

Detailed project documentation is maintained in the `docs/` directory.

| Document | Description |
|---|---|
| `INSTALL.md` | Installation instructions |
| `DEPLOY.md` | Server deployment and configuration |
| `CONFIG.md` | Application configuration |
| `DATABASE.md` | Database structure and management |
| `USER_GUIDE.md` | CMS usage and administration |
| `DEPENDENCIES.md` | Third-party libraries and licences |
| `CHANGELOG.md` | Version history and changes |
| `AUDIT.md` | Audit findings and technical observations |

## Development & Maintenance

Development is carried out with a focus on:

- Reliability, security and stability.
- Clean, maintainable and well-organised code.
- Responsive design across desktop, tablet and mobile devices.
- Accessibility and usability.
- Consistency in design and user experience.
- Backward compatibility wherever practical.
- Efficient performance and minimal unnecessary dependencies.

Existing functionality and the established visual design should be preserved unless a modification is genuinely necessary or explicitly requested.

## Development Status

The website is under active development. Features, content, design and functionality may evolve as the project progresses.

## Repository

This is the public repository for the SMC Website project. It serves as the central location for maintaining source code, tracking changes and managing future development. Release packages and source archives are available on the [Releases](https://github.com/bungakku/SMC-Website/releases) page.

---

<p align="center">
  Designed and maintained by <a href="https://biswazit.in">BungAku</a>
</p>
