# local_cert_api

Moodle local plugin exposing certificate lookup APIs for SimpleCertificate and Course Certificate.

## Overview

This plugin provides Moodle web service endpoints to:
- fetch the latest SimpleCertificate issue code and download URL
- fetch the latest SimpleCertificate PDF as Base64
- fetch the latest Course Certificate issue code
- fetch the latest Course Certificate PDF as Base64

It is designed for use in Moodle 4.1+ environments.

## Requirements

- Moodle 4.1 or newer
- Plugin installed in `local/cert_api`

## Installation

1. Copy the `cert_api` folder into `moodle/local/`
2. Visit `Site administration > Notifications` to install the plugin
3. Configure the web service and enable the service `local_cert_api_service`
4. Add the functions to a web service token or service user as needed

## Available web service functions

### `local_cert_api_get_cert_code`
Returns the latest SimpleCertificate issue for a user/course.

Parameters:
- `userid` (int)
- `courseid` (int)

Response:
- `status` (`ok` or `notfound`)
- `userid`
- `courseid`
- `issueid`
- `code`
- `downloadurl`
- `message`

### `local_cert_api_get_cert_pdf`
Returns the latest SimpleCertificate PDF as Base64.

Parameters:
- `userid` (int)
- `courseid` (int)

Response:
- `status` (`ok`, `notfound`, `error`)
- `userid`
- `courseid`
- `issueid`
- `code`
- `pdf_base64`
- `message`
- `url`
- `http`
- `ctype`

### `local_cert_api_get_coursecert_code`
Returns the latest Course Certificate issue code for a user/course.

Parameters:
- `userid` (int)
- `courseid` (int)

Response:
- `status` (`ok` or `notfound`)
- `userid`
- `courseid`
- `issueid`
- `templateid`
- `code`
- `timecreated`
- `message`

### `local_cert_api_get_coursecert_pdf`
Returns the latest Course Certificate PDF as Base64.

Parameters:
- `userid` (int)
- `courseid` (int)

Response:
- `status` (`ok`, `notfound`, `error`)
- `userid`
- `courseid`
- `issueid`
- `templateid`
- `code`
- `filename`
- `pdf_base64`
- `message`
- `contextid`

## Usage example

Use Moodle's web service endpoint with a valid token:

```text
https://yourmoodle.example.com/webservice/rest/server.php?moodlewsrestformat=json&wsfunction=local_cert_api_get_cert_code&userid=123&courseid=45&wstoken=YOUR_TOKEN
```

## Notes

- The plugin defines its web service functions in `db/services.php`.
- `get_cert_pdf` tries file pool lookup first, then regenerates the certificate, and finally falls back to the SimpleCertificate downloader.
- `get_coursecert_pdf` checks both the template context and the system context for the stored PDF.

## License

This plugin is licensed under `GPL v2`.
