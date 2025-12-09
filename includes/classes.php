<?php

/**
 * RAY PASEUR
 *
 * This class uses cURL to make a POST-method request to a given URL
 * The resulting object contains the response, including any errors
 *
 * This may be used to start an asynchronous process
 * Property 'title' is a comment field to identify the object
 *
 * http://php.net/manual/en/book.curl.php
 * https://curl.haxx.se/libcurl/c/
 * https://curl.haxx.se/libcurl/c/libcurl-errors.html
 */
Class POST_Response_Object
{
    public $href, $post_string, $title, $http_code, $errno, $error, $info, $document;

    public function __construct($href, $post_array=[], $title=NULL) {
        // Activate this to avoid timeout for long running script
        // set_time_limit(30);

        // Store the call information
        $this->href  = $href;
        $this->title = $title;

        // Create the referrer (non-Unix systems, REQUEST_SCHEME may not be present)
        $refer = 'https' . '://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];

        // Prepare the post string arguments, if any
        $this->post_string = http_build_query($post_array);

        // Make the request
        if (!$this->my_curl($href, $this->post_string, $refer)) {
            // Activate this to see the errors as they occur
            // trigger_error("Errno: $this->errno; HTTP: $this->http_code; URL: $this->href", E_USER_WARNING);
        }
    }

    // NOTE THE TIMEOUT!  It is deliberately set to a short time to keep the script from waiting for a long-running job to finish.
    protected function my_curl($url, $post_string, $refer, $timeout=2)
    {
        // Prepare the cURL call
        $curl = curl_init();
        curl_setopt( $curl, CURLOPT_URL,            $url           );
        curl_setopt( $curl, CURLOPT_REFERER,        $refer         );
        curl_setopt( $curl, CURLOPT_HEADER,         FALSE          );
        curl_setopt( $curl, CURLOPT_POST,           TRUE           );
        curl_setopt( $curl, CURLOPT_POSTFIELDS,     $post_string   );
        curl_setopt( $curl, CURLOPT_ENCODING,       'gzip,deflate' );
        curl_setopt( $curl, CURLOPT_TIMEOUT,        $timeout       );
        curl_setopt( $curl, CURLOPT_RETURNTRANSFER, TRUE           );
        curl_setopt( $curl, CURLOPT_FOLLOWLOCATION, TRUE           );
        curl_setopt( $curl, CURLOPT_FAILONERROR,    FALSE          );

        curl_setopt( $curl, CURLOPT_SSLVERSION,     CURL_SSLVERSION_DEFAULT  );
        curl_setopt( $curl, CURLOPT_SSL_VERIFYHOST, 0  ); // NO VERIFICATION
        curl_setopt( $curl, CURLOPT_SSL_VERIFYPEER, 0  ); // NO VERIFICATION

        // Set the location of the Cookie Jar (this file will be overwritten)
        curl_setopt( $curl, CURLOPT_COOKIEFILE,     'cookie.txt' );
        curl_setopt( $curl, CURLOPT_COOKIEJAR,      'cookie.txt' );

        // Run the cURL request and get the results
        $this->document  = curl_exec($curl);
        $this->errno     = curl_errno($curl);
        $this->info      = curl_getinfo($curl);
        $this->http_code = $this->info['http_code'];
        curl_close($curl);

        // Return the object
        return $this;
    }
}
?>