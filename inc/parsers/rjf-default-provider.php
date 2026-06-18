
<?php

    class RJF_Default_povider implements RJF_Provider_Interface {

        public function XML_parser($xmlData){

            $items = [];
            foreach($xmlData["xml"]->channel->item as $job){

                $vacancy = $job->content->Vacancy;

                $quid = $vacancy->Id;
                // Build safe unique ID
                if (empty($quid)) {
                    $quid = (string) $job->guid;
                }

                if (empty($quid)) {
                    $quid = (string) $job->link;
                }
                if(empty($vacancy)) break;
                $items[] = [
                    'title' => esc_html($vacancy->Title),
                    'description' => esc_html($vacancy->Description),
                    'department' => (string) $vacancy->Department,
                    'industry' => (string) $vacancy->Industries,
                    'jobType' => (string) $vacancy->JobTypes,
                    'location' => (string) $vacancy->Location,
                    'salary' => (string) $vacancy->Salary,
                    'hashValue' => md5($quid)
                ];
            }

            //$XMLResults["data"] = $items;
            return $items;
        }

        public function Json_parser($jsonData){
            $items = [];
            foreach($jsonData as $content){
                $job= $content["content"]["Vacancy"];
                $quid = $job["Id"];
                // Build safe unique ID
                if (empty($quid)) {
                    $quid = (string) $content["guid"];
                }
                if (empty($quid)) {
                    $quid = (string) $content["link"];
                }
                $items[] =[
                    'title' => esc_html((string) $job["Title"]) ,
                    'description' => (string) $job["Description"],
                    'department' => esc_html((string) $job['Department']),
                    'industry' => esc_html((string) $job['Industries']),
                    'jobType' => esc_html((string) $job['JobTypes']),
                    'location' => esc_html((string) $job['Location']),
                    'salary' => esc_html((string) $job['Salary']),
                    'hashValue' => md5($quid),
                    'Id' => $quid,
                ];
            }
            //   $JSonResults["Errors"] = "<p>JSON</p>";
            $JSonResults["data"] = $items;
            return $items ;
        }
    }
