# QR codes

Select a QR code and download it as an SVG or a 1024-pixel PNG. The code points to the network's
`/qr/?x=UID` tracking page, not directly to its redirect destination. Records
without a UID cannot be downloaded. QR generation runs in the browser and
requires JavaScript and access to the QR library on jsDelivr.
Downloads are named `LOOPIS-QR-Name` with the selected file extension; unsafe
filename characters are replaced, and unnamed records use their ID instead.
