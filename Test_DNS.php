<?php
if (!dns_get_record("penfed.org", DNS_ALL)) echo "returned false";
else print_r(dns_get_record("www.penfed.org", DNS_ALL), true);
?>