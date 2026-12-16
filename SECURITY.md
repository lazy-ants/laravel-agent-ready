# Security policy

## Reporting a vulnerability

Please report vulnerabilities privately through GitHub: open the **Security** tab of this repository and choose **Report a vulnerability**. Do not open a public issue.

Include the package version, a description of the problem and, if possible, a minimal reproduction. This is a small open-source project, so please allow some days for a first reply.

## Supported versions

Only the latest release receives fixes.

## Scope

Of particular interest:

- values that escape the `<script>` element or the JSON string in the JSON-LD output,
- values that inject extra lines or directives into robots.txt or llms.txt,
- unsafe file writes by `agent-ready:robots --write`.

Robots rules are advisory and not an access control mechanism; crawlers that ignore them are not a vulnerability in this package.
